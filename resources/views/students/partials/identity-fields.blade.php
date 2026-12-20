<x-input name="nama" label="Nama lengkap" :value="$student->nama" required class="lg:col-span-2" maxlength="150" />
<x-select name="jenis_kelamin" label="Jenis kelamin" :options="['L' => 'Laki-laki', 'P' => 'Perempuan']" :value="$student->jenis_kelamin" required />
<x-input name="nis" :label="($public ?? false) ? 'NIS (jika sudah ada)' : 'NIS / Nomor induk'" :value="$student->nis" maxlength="30" />
<x-input name="nisn" label="NISN" :value="$student->nisn" inputmode="numeric" maxlength="10" hint="10 digit angka" />
<x-input name="nik" label="NIK" :value="$student->nik" inputmode="numeric" maxlength="16" hint="16 digit angka" />
<x-input name="tempat_lahir" label="Tempat lahir" :value="$student->tempat_lahir" required maxlength="100" />
<x-input name="tanggal_lahir" type="date" label="Tanggal lahir" :value="$student->tanggal_lahir?->format('Y-m-d')" required :max="now()->toDateString()" :hint="($public ?? false) ? null : 'Menentukan hitungan pendapatan (usia < '.\App\Models\Student::revenueMaxAge().' tahun)'" />
<x-input name="telepon" label="Nomor telepon / WhatsApp" :value="$student->telepon" inputmode="tel" maxlength="25" />
<x-textarea name="alamat" label="Alamat" :value="$student->alamat" class="sm:col-span-2 lg:col-span-3" maxlength="500" />
<x-input name="nama_ayah" label="Nama ayah" :value="$student->nama_ayah" required maxlength="150" />
<x-input name="nama_ibu" label="Nama ibu" :value="$student->nama_ibu" required maxlength="150" />
<x-input name="nama_wali" label="Nama wali" :value="$student->nama_wali" maxlength="150" />
