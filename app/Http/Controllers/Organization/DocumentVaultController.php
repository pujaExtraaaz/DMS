<?php

namespace App\Http\Controllers\Organization;

use App\Domains\Organization\Models\Company;
use App\Domains\Organization\Models\DocumentVaultFile;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentVaultController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeView();

        $requestedMode = $request->input('mode', $request->input('view', 'grid'));
        $viewMode = in_array($requestedMode, ['grid', 'list'], true) ? $requestedMode : 'grid';

        $documents = DocumentVaultFile::query()
            ->with('uploader')
            ->when(auth()->user()?->company_id, fn ($q) => $q->where('company_id', auth()->user()->company_id))
            ->latest('id')
            ->get();

        return view('organization.document-vault.index', [
            'documents' => $documents,
            'viewMode' => $viewMode,
            'maxDocuments' => DocumentVaultFile::MAX_DOCUMENTS,
            'maxBytes' => DocumentVaultFile::MAX_BYTES,
            'canUpload' => $this->canUpload(),
            'canEdit' => $this->canEdit(),
            'canDelete' => $this->canDelete(),
            'canDownload' => $this->canDownload(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeUpload();

        $validated = $request->validate([
            'document_name' => 'nullable|string|max:255',
            'document' => 'required|file|max:2048|mimes:'.implode(',', DocumentVaultFile::ALLOWED_MIMES),
        ], [
            'document.max' => 'Maximum file size allowed is 2 MB.',
            'document.mimes' => 'Unsupported file type. Allowed: PDF, DOC, DOCX, XLS, XLSX, CSV, TXT, PNG, JPG, JPEG, WEBP.',
        ]);

        $file = $request->file('document');
        if ($file->getSize() > DocumentVaultFile::MAX_BYTES) {
            throw ValidationException::withMessages([
                'document' => 'Maximum file size allowed is 2 MB.',
            ]);
        }

        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: '');
        if (! in_array($extension, DocumentVaultFile::ALLOWED_EXTENSIONS, true)) {
            throw ValidationException::withMessages([
                'document' => 'Unsupported file type.',
            ]);
        }

        $companyId = auth()->user()?->company_id ?? Company::resolveCurrent()?->id;

        return DB::transaction(function () use ($validated, $file, $extension, $companyId) {
            $countQuery = DocumentVaultFile::query()->lockForUpdate();
            if ($companyId) {
                $countQuery->where('company_id', $companyId);
            }
            if ($countQuery->count() >= DocumentVaultFile::MAX_DOCUMENTS) {
                throw ValidationException::withMessages([
                    'document' => 'Document Vault limit reached (maximum '.DocumentVaultFile::MAX_DOCUMENTS.' documents). Delete a document to free a slot.',
                ]);
            }

            $originalName = $file->getClientOriginalName();
            $displayName = trim((string) ($validated['document_name'] ?? '')) ?: pathinfo($originalName, PATHINFO_FILENAME);
            $storedName = Str::uuid()->toString().'.'.$extension;
            $path = $file->storeAs('document-vault/'.($companyId ?: 'shared'), $storedName, 'local');

            DocumentVaultFile::create([
                'company_id' => $companyId,
                'document_name' => $displayName,
                'original_file_name' => $originalName,
                'stored_path' => $path,
                'disk' => 'local',
                'mime_type' => $file->getMimeType(),
                'extension' => $extension,
                'file_size' => $file->getSize(),
                'uploaded_by' => auth()->id(),
            ]);

            return redirect()
                ->route('organization.document-vault.index')
                ->with('success', 'Document uploaded successfully.');
        });
    }

    public function show(DocumentVaultFile $documentVault): View
    {
        $this->authorizeView();
        $this->assertCompanyScope($documentVault);
        $documentVault->load('uploader');

        return view('organization.document-vault.show', [
            'document' => $documentVault,
            'canEdit' => $this->canEdit(),
            'canDelete' => $this->canDelete(),
            'canDownload' => $this->canDownload(),
        ]);
    }

    public function edit(DocumentVaultFile $documentVault): View
    {
        $this->authorizeEdit();
        $this->assertCompanyScope($documentVault);

        return view('organization.document-vault.edit', [
            'document' => $documentVault,
            'maxBytes' => DocumentVaultFile::MAX_BYTES,
        ]);
    }

    public function update(Request $request, DocumentVaultFile $documentVault): RedirectResponse
    {
        $this->authorizeEdit();
        $this->assertCompanyScope($documentVault);

        $validated = $request->validate([
            'document_name' => 'required|string|max:255',
            'document' => 'nullable|file|max:2048|mimes:'.implode(',', DocumentVaultFile::ALLOWED_MIMES),
        ], [
            'document.max' => 'Maximum file size allowed is 2 MB.',
        ]);

        $documentVault->document_name = $validated['document_name'];

        if ($request->hasFile('document')) {
            $file = $request->file('document');
            if ($file->getSize() > DocumentVaultFile::MAX_BYTES) {
                throw ValidationException::withMessages([
                    'document' => 'Maximum file size allowed is 2 MB.',
                ]);
            }

            $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: '');
            if (! in_array($extension, DocumentVaultFile::ALLOWED_EXTENSIONS, true)) {
                throw ValidationException::withMessages([
                    'document' => 'Unsupported file type.',
                ]);
            }

            $disk = Storage::disk($documentVault->disk ?: 'local');
            if ($documentVault->stored_path && $disk->exists($documentVault->stored_path)) {
                $disk->delete($documentVault->stored_path);
            }

            $companyId = $documentVault->company_id ?: (auth()->user()?->company_id ?? 'shared');
            $storedName = Str::uuid()->toString().'.'.$extension;
            $path = $file->storeAs('document-vault/'.$companyId, $storedName, 'local');

            $documentVault->fill([
                'original_file_name' => $file->getClientOriginalName(),
                'stored_path' => $path,
                'mime_type' => $file->getMimeType(),
                'extension' => $extension,
                'file_size' => $file->getSize(),
            ]);
        }

        $documentVault->save();

        return redirect()
            ->route('organization.document-vault.show', $documentVault)
            ->with('success', 'Document updated successfully.');
    }

    public function destroy(DocumentVaultFile $documentVault): RedirectResponse
    {
        $this->authorizeDelete();
        $this->assertCompanyScope($documentVault);

        $disk = Storage::disk($documentVault->disk ?: 'local');
        if ($documentVault->stored_path && $disk->exists($documentVault->stored_path)) {
            $disk->delete($documentVault->stored_path);
        }

        $documentVault->delete();

        return redirect()
            ->route('organization.document-vault.index')
            ->with('success', 'Document deleted. A vault slot is now available.');
    }

    public function download(DocumentVaultFile $documentVault): StreamedResponse
    {
        $this->authorizeDownload();
        $this->assertCompanyScope($documentVault);
        abort_unless($documentVault->storageExists(), 404);

        return Storage::disk($documentVault->disk ?: 'local')->download(
            $documentVault->stored_path,
            $documentVault->original_file_name
        );
    }

    protected function assertCompanyScope(DocumentVaultFile $document): void
    {
        $companyId = auth()->user()?->company_id;
        if ($companyId && $document->company_id && (int) $document->company_id !== (int) $companyId) {
            abort(403);
        }
    }

    protected function user(): mixed
    {
        return auth()->user();
    }

    protected function isPrivileged(): bool
    {
        $user = $this->user();

        return $user && $user->hasAnyRole(['super-admin', 'client-admin']);
    }

    protected function authorizeView(): void
    {
        abort_unless($this->isPrivileged() || $this->user()?->can('document_vault.view') || $this->user()?->can('document_vault.manage') || $this->user()?->can('organization.view'), 403);
    }

    protected function authorizeUpload(): void
    {
        abort_unless($this->canUpload(), 403);
    }

    protected function authorizeEdit(): void
    {
        abort_unless($this->canEdit(), 403);
    }

    protected function authorizeDelete(): void
    {
        abort_unless($this->canDelete(), 403);
    }

    protected function authorizeDownload(): void
    {
        abort_unless($this->canDownload(), 403);
    }

    protected function canUpload(): bool
    {
        $user = $this->user();

        return $this->isPrivileged() || ($user && ($user->can('document_vault.upload') || $user->can('document_vault.create') || $user->can('document_vault.manage')));
    }

    protected function canEdit(): bool
    {
        $user = $this->user();

        return $this->isPrivileged() || ($user && ($user->can('document_vault.edit') || $user->can('document_vault.manage')));
    }

    protected function canDelete(): bool
    {
        $user = $this->user();

        return $this->isPrivileged() || ($user && ($user->can('document_vault.delete') || $user->can('document_vault.manage')));
    }

    protected function canDownload(): bool
    {
        $user = $this->user();

        return $this->isPrivileged() || ($user && ($user->can('document_vault.download') || $user->can('document_vault.view') || $user->can('document_vault.manage')));
    }
}
