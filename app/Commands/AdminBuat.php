<?php
namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class AdminBuat extends BaseCommand
{
    protected $group = 'Jelajah';
    protected $name = 'admin:buat';
    protected $description = 'Buat akun admin, atau jadikan akun yang ada sebagai admin.';
    protected $usage = 'admin:buat email@contoh.com';

    public function run(array $params)
    {
        $email = strtolower(trim($params[0] ?? CLI::prompt('Email admin')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) return CLI::error('Email tidak valid.');
        $t = db_connect()->table('users');
        if ($t->where('email', $email)->countAllResults()) {
            db_connect()->table('users')->update(['role' => 'admin'], ['email' => $email]);
            return CLI::write("$email sekarang admin.", 'green');
        }
        $sandi = CLI::prompt('Password (minimal 8 karakter)');
        if (strlen($sandi) < 8) return CLI::error('Password terlalu pendek.');
        db_connect()->table('users')->insert(['nama' => 'Admin', 'email' => $email, 'password' => password_hash($sandi, PASSWORD_DEFAULT), 'role' => 'admin']);
        CLI::write('Akun admin dibuat.', 'green');
    }
}
