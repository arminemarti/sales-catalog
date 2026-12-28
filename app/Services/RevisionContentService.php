<?php

namespace App\Services;

use App\Models\MaterialRevision;
use App\Models\Proposal;
use App\Models\Script;
use Illuminate\Http\UploadedFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use Throwable;

class RevisionContentService
{
    /**
     * Сохранение содержимого скрипта.
     */
    public function saveScript(
        MaterialRevision $revision,
        array $data
    ): Script {
        $this->ensureDraft($revision);
        $this->ensureMaterialType($revision, 'script');

        $validator = Validator::make($data, [
            'content' => ['required', 'string'],
            'stage' => ['nullable', 'string', 'max:255'],
            'channel' => ['nullable', 'string', 'max:255'],
            'internal_notes' => ['nullable', 'string'],
        ]);

        $validated = $validator->validate();

        return DB::transaction(function () use ($revision, $validated) {
            $lockedRevision = MaterialRevision::query()
                ->lockForUpdate()
                ->findOrFail($revision->id);

            $this->ensureDraft($lockedRevision);

            return Script::updateOrCreate(
                ['revision_id' => $lockedRevision->id],
                [
                    'content' => $validated['content'],
                    'stage' => $validated['stage'] ?? null,
                    'channel' => $validated['channel'] ?? null,
                    'internal_notes' => $validated['internal_notes'] ?? null,
                ]
            );
        });
    }

    /**
     * Загрузка PDF для коммерческого предложения.
     */

    public function saveProposal(
        MaterialRevision $revision,
        UploadedFile $file
    ): Proposal {
        $this->ensureDraft($revision);
        $this->ensureMaterialType($revision, 'proposal');

        $validated = Validator::make(
            ['file' => $file],
            [
                'file' => [
                    'required',
                    'file',
                    'mimes:pdf',
                    'max:25600',
                ],
            ]
        )->validate();

        $directory = 'proposals/' . $revision->id;
        $filename = Str::uuid() . '.pdf';

        $path = $validated['file']->storeAs(
            $directory,
            $filename,
            'private'
        );

        if (!$path) {
            throw new \RuntimeException('Не удалось сохранить PDF-файл.');
        }

        $oldFilePath = null;

        try {
            $proposal = DB::transaction(function () use ($revision, $validated, $path, &$oldFilePath) {
                $lockedRevision = MaterialRevision::query()
                    ->lockForUpdate()
                    ->findOrFail($revision->id);

                $this->ensureDraft($lockedRevision);

                $proposal = Proposal::query()
                    ->where('revision_id', $lockedRevision->id)
                    ->first();

                if ($proposal) {
                    $oldFilePath = $proposal->file_path;
                }

                return Proposal::updateOrCreate(
                    ['revision_id' => $lockedRevision->id],
                    [
                        'original_filename' => $validated['file']->getClientOriginalName(),
                        'file_path' => $path,
                        'mime_type' => $validated['file']->getMimeType()
                            ?: 'application/pdf',
                        'file_size' => $validated['file']->getSize(),
                    ]
                );
            });
        } catch (Throwable $exception) {
            Storage::disk('private')->delete($path);

            throw $exception;
        }

        // Удаляем предыдущий PDF после успешного сохранения новой записи.
        if ($oldFilePath && $oldFilePath !== $path) {
            Storage::disk('private')->delete($oldFilePath);
        }

        return $proposal;
    }

    public function uploadProposal(
        Request $request,
        MaterialRevision $revision,
        RevisionContentService $contentService
    ) {
        $request->validate([
            'file' => ['required', 'file', 'mimes:pdf', 'max:25600'],
        ]);

        $proposal = $contentService->saveProposal(
            $revision,
            $request->file('file')
        );

        return response()->json([
            'message' => 'PDF успешно загружен',
            'proposal' => $proposal,
        ]);
    }

    /**
     * Проверяем, что редакция ещё является черновиком.
     */
    private function ensureDraft(MaterialRevision $revision): void
    {
        if ($revision->status !== MaterialRevision::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'revision' => 'Можно изменять содержимое только черновика.',
            ]);
        }
    }

    /**
     * Проверяем тип материала.
     */
    private function ensureMaterialType(
        MaterialRevision $revision,
        string $expectedType
    ): void {
        $actualType = $revision->variant()
            ->with('material')
            ->firstOrFail()
            ->material
            ->type;

        if ($actualType !== $expectedType) {
            throw ValidationException::withMessages([
                'revision' => 'Тип материала не соответствует содержимому.',
            ]);
        }
    }
}
