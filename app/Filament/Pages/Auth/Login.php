<?php

namespace App\Filament\Pages\Auth;

use App\Models\User;
use App\Support\TrustedDevices;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\MultiFactor\MultiFactorChallenge;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Filament\Forms\Components\Radio;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Arr;

/** Входът в панела с избор "Запомни това устройство" при кода от приложението. */
class Login extends BaseLogin
{
    protected function getMultiFactorChallenge(): MultiFactorChallenge
    {
        return TrustedChallenge::make();
    }

    #[\Filament\Support\Components\Attributes\Unexposed]
    public function defaultMultiFactorChallengeForm(Schema $schema): Schema
    {
        return $schema
            ->components(function (): array {
                $user = $this->getUserUndertakingMultiFactorAuthentication();
                if (! $user instanceof Authenticatable) {
                    return [];
                }

                return [
                    ...Arr::wrap($this->getMultiFactorProviderFormComponent()),
                    ...$this->getMultiFactorChallenge()->getChallengeFormComponents($user),
                    Radio::make('trust')->label('На това устройство')->options(TrustedDevices::OPTIONS)->default('30'),
                ];
            })
            ->statePath('data.multiFactor');
    }

    public function authenticate(): ?LoginResponse
    {
        $withCode = $this->isSubmittingMultiFactorChallenge();
        $trust = (string) ($this->data['multiFactor']['trust'] ?? 'no');

        $response = parent::authenticate();

        $user = Filament::auth()->user();
        if ($response && $withCode && $user instanceof User) {
            TrustedDevices::remember($user, $trust);
        }

        return $response;
    }
}
