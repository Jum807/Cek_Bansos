<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Session;
use Kreait\Firebase\Factory;

class DashboardController extends Controller
{
    public function index()
    {
        if (Session::get('role') !== 'admin_sistem') {
            return redirect('/login')->with('error', 'Akses ditolak!');
        }

        $db = (new Factory)
            ->withServiceAccount(base_path(env('FIREBASE_CREDENTIALS')))
            ->withDatabaseUri(env('FIREBASE_DATABASE_URL')) 
            ->createDatabase();

        $users = $db->getReference('users')->getValue() ?? [];
        $totalAtasan = 0;
        foreach ($users as $u) {
            if (($u['role'] ?? null) === 'atasan') {
                $totalAtasan++;
            }
        }

        return view('dashboard.admin', compact('totalAtasan'));
    }
}
