<?php

namespace App\Filament\Pages\Auth;

use App\Services\Audit\AuditLogger;
use Filament\Auth\Pages\EditProfile;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Hash;
use SensitiveParameter;

/**
 * "A minha palavra-passe" (menu do utilizador). Também é o ecrã obrigatório depois de um
 * administrador criar a conta ou mudar a palavra-passe (users.must_change_password).
 */
class EditPassword extends EditProfile
{
    protected static ?string $slug = 'palavra-passe';

    public static function getLabel(): string
    {
        return 'Palavra-passe';
    }

    public function getTitle(): string|Htmlable
    {
        return 'A sua palavra-passe';
    }

    public function getSubheading(): ?string
    {
        return $this->getUser()->must_change_password
            ? 'Por segurança, defina uma palavra-passe só sua antes de continuar.'
            : null;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            $this->getPasswordFormComponent()
                ->label('Nova palavra-passe')
                ->required()
                ->minLength(8)
                ->rule(fn () => function (string $attribute, #[SensitiveParameter] mixed $value, \Closure $fail) {
                    if (is_string($value) && Hash::check($value, $this->getUser()->password)) {
                        $fail('Tem de ser diferente da palavra-passe atual.');
                    }
                }),
            $this->getPasswordConfirmationFormComponent()->label('Confirmar nova palavra-passe'),
            $this->getCurrentPasswordFormComponent()->label('Palavra-passe atual')->belowContent(null)->visible(),
        ]);
    }

    protected function mutateFormDataBeforeSave(#[SensitiveParameter] array $data): array
    {
        $data['must_change_password'] = false;

        return $data;
    }

    protected function afterSave(): void
    {
        AuditLogger::log('user.password_changed', $this->getUser(), changes: ['via' => 'painel']);
    }

    protected function getRedirectUrl(): ?string
    {
        return filament()->getUrl();
    }
}
