<?php

namespace Tests\Feature\Organization;

use App\Domains\Organization\Models\Company;
use App\Domains\Organization\Models\DocumentVaultFile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DocumentVaultTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'document_vault.view',
            'document_vault.upload',
            'document_vault.edit',
            'document_vault.delete',
            'document_vault.download',
            'document_vault.manage',
        ] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $this->company = Company::create([
            'name' => 'Vault Co',
            'legal_name' => 'Vault Co Ltd',
            'code' => 'VLT',
            'is_active' => true,
        ]);

        $role = Role::firstOrCreate(['name' => 'vault-tester', 'guard_name' => 'web']);
        $role->syncPermissions([
            'document_vault.view',
            'document_vault.upload',
            'document_vault.edit',
            'document_vault.delete',
            'document_vault.download',
            'document_vault.manage',
        ]);

        $this->user = User::factory()->create(['company_id' => $this->company->id]);
        $this->user->assignRole($role);

        Storage::fake('local');
    }

    public function test_upload_valid_document(): void
    {
        $file = UploadedFile::fake()->create('policy.pdf', 500, 'application/pdf');

        $response = $this->actingAs($this->user)->post(route('organization.document-vault.store'), [
            'document_name' => 'Company Policy',
            'document' => $file,
        ]);

        $response->assertRedirect(route('organization.document-vault.index'));
        $this->assertDatabaseHas('document_vault_files', [
            'document_name' => 'Company Policy',
            'company_id' => $this->company->id,
            'uploaded_by' => $this->user->id,
        ]);
    }

    public function test_rejects_file_over_2mb(): void
    {
        $file = UploadedFile::fake()->create('big.pdf', 3000, 'application/pdf');

        $response = $this->actingAs($this->user)->from(route('organization.document-vault.index'))
            ->post(route('organization.document-vault.store'), [
                'document' => $file,
            ]);

        $response->assertRedirect(route('organization.document-vault.index'));
        $response->assertSessionHasErrors('document');
        $this->assertSame(0, DocumentVaultFile::count());
    }

    public function test_enforces_fifteen_document_limit(): void
    {
        for ($i = 0; $i < 15; $i++) {
            DocumentVaultFile::create([
                'company_id' => $this->company->id,
                'document_name' => "Doc {$i}",
                'original_file_name' => "doc{$i}.pdf",
                'stored_path' => "document-vault/{$this->company->id}/doc{$i}.pdf",
                'disk' => 'local',
                'mime_type' => 'application/pdf',
                'extension' => 'pdf',
                'file_size' => 100,
                'uploaded_by' => $this->user->id,
            ]);
        }

        $file = UploadedFile::fake()->create('extra.pdf', 100, 'application/pdf');

        $response = $this->actingAs($this->user)->from(route('organization.document-vault.index'))
            ->post(route('organization.document-vault.store'), [
                'document' => $file,
            ]);

        $response->assertSessionHasErrors('document');
        $this->assertSame(15, DocumentVaultFile::count());
    }

    public function test_delete_frees_slot(): void
    {
        $doc = DocumentVaultFile::create([
            'company_id' => $this->company->id,
            'document_name' => 'Temp',
            'original_file_name' => 'temp.pdf',
            'stored_path' => "document-vault/{$this->company->id}/temp.pdf",
            'disk' => 'local',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'file_size' => 100,
            'uploaded_by' => $this->user->id,
        ]);

        $this->actingAs($this->user)
            ->delete(route('organization.document-vault.destroy', $doc))
            ->assertRedirect(route('organization.document-vault.index'));

        $this->assertDatabaseMissing('document_vault_files', ['id' => $doc->id]);
    }
}
