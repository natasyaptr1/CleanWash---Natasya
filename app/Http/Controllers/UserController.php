<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Pengelolaan akun pengguna - khusus SUPERADMIN. */
class UserController extends Controller
{
    public function index(Request $r)
    {
        $data = User::query()
            ->when($r->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('email', 'like', "%$s%")))
            ->when($r->peran, fn ($q, $p) => $q->where('peran', $p))
            ->orderByDesc('aktif')->orderBy('name')
            ->paginate(10)->withQueryString();
        return view('pengguna.index', compact('data'));
    }

    public function create()
    {
        return view('pengguna.form', ['user' => new User(['peran' => 'FO', 'aktif' => true])]);
    }

    public function store(Request $r)
    {
        $v = $r->validate([
            'name'     => 'required|string|max:100',
            'email'    => 'required|email|max:150|unique:users,email',
            'peran'    => ['required', Rule::in(array_keys(User::PERAN))],
            'password' => 'required|string|min:8|confirmed',
        ]);
        $user = new User();
        $user->forceFill($v + ['aktif' => $r->boolean('aktif')])->save();
        return redirect()->route('pengguna.index')->with('ok', "Akun {$user->name} dibuat.");
    }

    public function edit(User $user)
    {
        return view('pengguna.form', compact('user'));
    }

    public function update(Request $r, User $user)
    {
        $v = $r->validate([
            'name'     => 'required|string|max:100',
            'email'    => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'peran'    => ['required', Rule::in(array_keys(User::PERAN))],
            'password' => 'nullable|string|min:8|confirmed',
        ]);
        $aktif = $r->boolean('aktif');

        // Superadmin tidak boleh mengunci dirinya sendiri
        if ($user->id === $r->user()->id && (!$aktif || $v['peran'] !== 'SUPERADMIN')) {
            return back()->withInput()->withErrors(['peran' => 'Akun Anda sendiri tidak bisa dinonaktifkan atau diturunkan perannya.']);
        }

        if (empty($v['password'])) {
            unset($v['password']);
        }
        $user->forceFill($v + ['aktif' => $aktif])->save();
        return redirect()->route('pengguna.index')->with('ok', "Akun {$user->name} diperbarui.");
    }

    public function destroy(Request $r, User $user)
    {
        if ($user->id === $r->user()->id) {
            return back()->withErrors(['hapus' => 'Anda tidak bisa menghapus akun Anda sendiri.']);
        }
        foreach (['transaksi_laundry', 'pembayaran', 'riwayat_status', 'revisi_transaksi', 'pengantaran'] as $tabel) {
            if (DB::table($tabel)->where('user_id', $user->id)->exists()) {
                return back()->withErrors(['hapus' => "{$user->name} sudah punya riwayat kerja. Nonaktifkan akunnya saja agar riwayat tetap utuh."]);
            }
        }
        $user->delete();
        return back()->with('ok', 'Akun dihapus.');
    }
}
