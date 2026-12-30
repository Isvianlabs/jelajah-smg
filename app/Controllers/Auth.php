<?php
namespace App\Controllers;

class Auth extends BaseController
{
    public function login()
    {
        if (session('uid')) return redirect()->to('/');
        if (! $this->request->is('post')) return view('auth', ['daftar' => false]);
        if (! service('throttler')->check(md5('login' . $this->request->getIPAddress()), 5, MINUTE)) {
            return $this->gagal('Terlalu banyak percobaan. Tunggu satu menit.');
        }
        $email = strtolower(trim((string) $this->request->getPost('email')));
        $u = db_connect()->table('users')->where('email', $email)->get()->getRowArray();
        if (! $u || ! password_verify((string) $this->request->getPost('password'), $u['password'])) {
            return $this->gagal('Email atau password salah.');
        }
        return $this->masuk($u, 'Berhasil masuk. Halo, ' . $u['nama'] . '!');
    }

    public function daftar()
    {
        if (session('uid')) return redirect()->to('/');
        if (! $this->request->is('post')) return view('auth', ['daftar' => true]);
        $aturan = [
            'nama' => ['rules' => 'required|max_length[100]', 'errors' => ['required' => 'Nama wajib diisi.']],
            'email' => ['rules' => 'required|valid_email|is_unique[users.email]', 'errors' => [
                'valid_email' => 'Format email belum benar.', 'is_unique' => 'Email ini sudah terdaftar. Silakan masuk.']],
            'password' => ['rules' => 'required|min_length[8]', 'errors' => ['min_length' => 'Password minimal 8 karakter.']],
            'ulang' => ['rules' => 'required|matches[password]', 'errors' => ['matches' => 'Ulangi password belum sama.']],
        ];
        if (! $this->validate($aturan)) {
            return $this->gagal('Akun belum dibuat. Periksa isian yang ditandai.')->with('errors', $this->validator->getErrors());
        }
        $u = ['nama' => trim($this->request->getPost('nama')), 'email' => strtolower(trim($this->request->getPost('email'))), 'role' => 'member'];
        db_connect()->table('users')->insert($u + ['password' => password_hash($this->request->getPost('password'), PASSWORD_DEFAULT)]);
        return $this->masuk($u + ['id' => db_connect()->insertID()], 'Akun berhasil dibuat. Kamu sudah masuk sebagai ' . $u['nama'] . '.');
    }

    private function masuk(array $u, string $pesan)
    {
        session()->regenerate();
        session()->set(['uid' => $u['id'], 'nama' => $u['nama'], 'role' => $u['role']]);
        return redirect()->to($u['role'] === 'admin' ? 'admin' : 'rencana')->with('pesan', $pesan);
    }

    private function gagal(string $pesan)
    {
        return redirect()->back()->withInput()->with('pesan', $pesan)->with('gagal', true);
    }

    public function logout()
    {
        session()->remove(['uid', 'nama', 'role']);
        session()->regenerate(true);
        return redirect()->to('/')->with('pesan', 'Kamu sudah keluar.');
    }
}
