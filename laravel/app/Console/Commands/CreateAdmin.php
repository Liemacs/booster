<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

/**
 * Creează un cont pentru panoul de administrare. Nu există înregistrare
 * publică: primul cont se face de aici, următoarele și din admin.
 *
 *   php artisan admin:create
 *   php artisan admin:create --name="Ana Popa" --email=ana@exemplu.md --role=editor
 *
 * Parola se cere ascuns; nu se dă ca opțiune, ca să nu rămână în istoricul shell-ului.
 * Fără terminal interactiv (--no-interaction) se generează una și se afișează o singură dată.
 */
#[Signature('admin:create
    {--name= : Numele afișat}
    {--email= : Adresa de email (unică)}
    {--role= : administrator (implicit), editor sau viewer (doar vizualizare)}')]
#[Description('Creează un cont pentru panoul de administrare')]
final class CreateAdmin extends Command
{
    public function handle(): int
    {
        $interactive = $this->input->isInteractive();

        $name = $this->option('name') ?: ($interactive ? text('Nume', required: true) : '');
        $email = $this->option('email') ?: ($interactive ? text('Email', required: true) : '');
        $role = $this->option('role')
            ?: ($interactive ? select('Rol', Role::options(), default: Role::Administrator->value) : Role::Administrator->value);

        $generated = null;
        $password = $interactive
            ? password('Parolă (minimum 12 caractere, cu litere și cifre)', required: true)
            : ($generated = Str::password(20, symbols: false));

        $validator = Validator::make(
            ['name' => trim((string) $name), 'email' => Str::lower(trim((string) $email)), 'role' => $role, 'password' => $password],
            [
                'name' => ['required', 'string', 'min:2', 'max:80'],
                'email' => ['required', 'email', 'max:255', Rule::unique(User::class, 'email')],
                'role' => ['required', Rule::enum(Role::class)],
                'password' => ['required', Password::defaults()],
            ],
            attributes: ['name' => 'nume', 'email' => 'email', 'role' => 'rol', 'password' => 'parolă'],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $data = $validator->validated();

        $user = new User(['name' => $data['name'], 'email' => $data['email']]);
        $user->forceFill([
            'password' => $data['password'],
            'role' => Role::from($data['role']),
            'status' => AccountStatus::Active,
            'email_verified_at' => Carbon::now(),
            'password_changed_at' => Carbon::now(),
        ])->save();

        $this->components->info("Contul {$user->email} ({$user->role->value}) a fost creat.");

        if ($generated !== null) {
            // Pe rândul ei, fără punctuație adăugată, ca să poată fi copiată întocmai.
            $this->components->warn('Parola generată (se afișează o singură dată):');
            $this->line('  '.$generated);
        }

        $this->line('  Autentificare: '.route('login'));
        $this->line('  La fiecare autentificare se trimite pe email un cod de șase cifre: coada trebuie să ruleze (php artisan queue:work).');

        return self::SUCCESS;
    }
}
