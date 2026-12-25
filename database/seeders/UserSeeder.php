<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seed default demo accounts and realistic dummy users for each role.
     */
    public function run(): void
    {
        $password = Hash::make('password');

        $adminRoleId = Role::where('slug', Role::HEAD_ADMIN)->value('id') ?? 1;
        $teacherRoleId = Role::where('slug', Role::TEACHER)->value('id') ?? 2;
        $studentRoleId = Role::where('slug', Role::STUDENT)->value('id') ?? 3;

        $users = [
            // Head Admins
            [
                'role_id' => $adminRoleId,
                'name' => 'Administrator',
                'username' => 'admin',
                'email' => 'admin@siakad.test',
                'phone' => '0811-1000-0001',
                'address' => 'Jl. Pendidikan No. 1, Jakarta Pusat',
                'password' => $password,
            ],
            [
                'role_id' => $adminRoleId,
                'name' => 'Rina Kusuma',
                'username' => 'rina_admin',
                'email' => 'rina.admin@siakad.test',
                'phone' => '0811-1000-0002',
                'address' => 'Jl. Merdeka No. 12, Jakarta Selatan',
                'password' => $password,
            ],

            // Teachers
            [
                'role_id' => $teacherRoleId,
                'name' => 'Demo Teacher',
                'username' => 'teacher',
                'email' => 'teacher@siakad.test',
                'phone' => '0812-2000-0001',
                'address' => 'Jl. Diponegoro No. 15, Bandung',
                'password' => $password,
            ],
            [
                'role_id' => $teacherRoleId,
                'name' => 'Budi Santoso, S.Pd',
                'username' => 'budi_santoso',
                'email' => 'budi.santoso@siakad.test',
                'phone' => '0812-2000-0002',
                'address' => 'Jl. Sudirman No. 28, Bandung',
                'password' => $password,
            ],
            [
                'role_id' => $teacherRoleId,
                'name' => 'Siti Rahmawati, M.Pd',
                'username' => 'siti_rahmawati',
                'email' => 'siti.rahmawati@siakad.test',
                'phone' => '0812-2000-0003',
                'address' => 'Jl. Ahmad Yani No. 45, Surabaya',
                'password' => $password,
            ],
            [
                'role_id' => $teacherRoleId,
                'name' => 'Hendra Wijaya, S.Si',
                'username' => 'hendra_wijaya',
                'email' => 'hendra.wijaya@siakad.test',
                'phone' => '0812-2000-0004',
                'address' => 'Jl. Gatot Subroto No. 9, Semarang',
                'password' => $password,
            ],

            // Primary Demo Student
            [
                'role_id' => $studentRoleId,
                'name' => 'Demo Student',
                'username' => 'student',
                'email' => 'student@siakad.test',
                'phone' => '0813-3000-0001',
                'address' => 'Jl. Melati No. 10, Jakarta Timur',
                'password' => $password,
            ],
        ];

        $dummyStudents = [
            ['Ahmad Fauzan', 'ahmad_fauzan', 'ahmad.fauzan@siakad.test', '0813-3000-0002', 'Jl. Kenanga No. 4, Jakarta Timur'],
            ['Aisyah Putri', 'aisyah_putri', 'aisyah.putri@siakad.test', '0813-3000-0003', 'Jl. Anggrek No. 18, Depok'],
            ['Bagas Pratama', 'bagas_pratama', 'bagas.pratama@siakad.test', '0813-3000-0004', 'Jl. Mawar No. 7, Bekasi'],
            ['Citra Lestari', 'citra_lestari', 'citra.lestari@siakad.test', '0813-3000-0005', 'Jl. Dahlia No. 21, Tangerang'],
            ['Dimas Saputra', 'dimas_saputra', 'dimas.saputra@siakad.test', '0813-3000-0006', 'Jl. Cempaka No. 11, Bogor'],
            ['Eka Wulandari', 'eka_wulandari', 'eka.wulandari@siakad.test', '0813-3000-0007', 'Jl. Flamboyan No. 3, Jakarta Barat'],
            ['Fajar Nugroho', 'fajar_nugroho', 'fajar.nugroho@siakad.test', '0813-3000-0008', 'Jl. Kamboja No. 14, Bekasi'],
            ['Gita Permata', 'gita_permata', 'gita.permata@siakad.test', '0813-3000-0009', 'Jl. Teratai No. 9, Depok'],
            ['Hafiz Ramadhan', 'hafiz_ramadhan', 'hafiz.ramadhan@siakad.test', '0813-3000-0010', 'Jl. Seruni No. 25, Jakarta Selatan'],
            ['Indah Sari', 'indah_sari', 'indah.sari@siakad.test', '0813-3000-0011', 'Jl. Bougenville No. 6, Tangerang'],
            ['Joko Susilo', 'joko_susilo', 'joko.susilo@siakad.test', '0813-3000-0012', 'Jl. Sakura No. 19, Bogor'],
            ['Kartika Dewi', 'kartika_dewi', 'kartika.dewi@siakad.test', '0813-3000-0013', 'Jl. Lavender No. 8, Jakarta Utara'],
            ['Lutfi Hakim', 'lutfi_hakim', 'lutfi.hakim@siakad.test', '0813-3000-0014', 'Jl. Tulip No. 16, Bekasi'],
            ['Maya Anggraini', 'maya_anggraini', 'maya.anggraini@siakad.test', '0813-3000-0015', 'Jl. Lily No. 2, Depok'],
            ['Nanda Kurniawan', 'nanda_kurniawan', 'nanda.kurniawan@siakad.test', '0813-3000-0016', 'Jl. Jasmine No. 30, Jakarta Pusat'],
            ['Olivia Maharani', 'olivia_maharani', 'olivia.maharani@siakad.test', '0813-3000-0017', 'Jl. Matahari No. 12, Tangerang'],
            ['Putra Mahendra', 'putra_mahendra', 'putra.mahendra@siakad.test', '0813-3000-0018', 'Jl. Pinus No. 5, Bogor'],
            ['Qori Amalia', 'qori_amalia', 'qori.amalia@siakad.test', '0813-3000-0019', 'Jl. Akasia No. 22, Jakarta Timur'],
            ['Rizky Hidayat', 'rizky_hidayat', 'rizky.hidayat@siakad.test', '0813-3000-0020', 'Jl. Mahoni No. 17, Bekasi'],
            ['Salsa Nabila', 'salsa_nabila', 'salsa.nabila@siakad.test', '0813-3000-0021', 'Jl. Jati No. 13, Depok'],
            ['Taufik Ismail', 'taufik_ismail', 'taufik.ismail@siakad.test', '0813-3000-0022', 'Jl. Meranti No. 27, Jakarta Barat'],
            ['Utami Rahayu', 'utami_rahayu', 'utami.rahayu@siakad.test', '0813-3000-0023', 'Jl. Cemara No. 1, Tangerang'],
            ['Vino Alamsyah', 'vino_alamsyah', 'vino.alamsyah@siakad.test', '0813-3000-0024', 'Jl. Beringin No. 20, Bogor'],
        ];

        foreach ($dummyStudents as [$name, $username, $email, $phone, $address]) {
            $users[] = [
                'role_id' => $studentRoleId,
                'name' => $name,
                'username' => $username,
                'email' => $email,
                'phone' => $phone,
                'address' => $address,
                'password' => $password,
            ];
        }

        foreach ($users as $user) {
            User::updateOrCreate(
                ['email' => $user['email']],
                $user
            );
        }

        $this->command->info('Seeded '.count($users).' user accounts.');
    }
}
