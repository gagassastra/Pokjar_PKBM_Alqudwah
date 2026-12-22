<?php

namespace Tests\Feature;

use App\Exports\StudentsExport;
use App\Exports\StudentsTemplateExport;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class StudentImportExportTest extends TestCase
{
    use RefreshDatabase;

    private function makeXlsxUpload(callable $populate, string $filename = 'siswa.xlsx'): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $populate($spreadsheet);

        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        $xlsxPath = $tmp.'.xlsx';
        @rename($tmp, $xlsxPath);

        $writer = new Xlsx($spreadsheet);
        $writer->save($xlsxPath);

        return new UploadedFile(
            $xlsxPath,
            $filename,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }

    public function test_guest_and_petugas_cannot_access_export_or_import(): void
    {
        $this->get('/siswa/export')->assertRedirect('/login');
        $this->get('/siswa/import')->assertRedirect('/login');
        $this->get('/siswa/import/template')->assertRedirect('/login');
        $this->post('/siswa/import', [])->assertRedirect('/login');

        $petugas = User::factory()->create();
        $this->actingAs($petugas);

        $this->get('/siswa/export')->assertForbidden();
        $this->get('/siswa/import')->assertForbidden();
        $this->get('/siswa/import/template')->assertForbidden();
        $this->post('/siswa/import', [])->assertForbidden();

        $this->get('/siswa')
            ->assertOk()
            ->assertDontSee('Export Excel')
            ->assertDontSee('Import Excel');
        $this->get('/siswa/create')
            ->assertOk()
            ->assertDontSee('Import Excel');
    }

    public function test_admin_can_see_export_import_buttons_and_import_page(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/siswa')
            ->assertOk()
            ->assertSee('Export Excel')
            ->assertSee('Import Excel');

        $this->get('/siswa/create')
            ->assertOk()
            ->assertSee('Import Excel');

        $this->get('/siswa/import')
            ->assertOk()
            ->assertSee('Import Data Siswa')
            ->assertSee('Unduh Template Excel');
    }

    public function test_admin_can_export_filtered_students_with_leading_zeros_and_formula_safety(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Student::factory()->kelas(8)->create([
            'nis' => '00123',
            'nisn' => '0012345678',
            'nik' => '3201234567890001',
            'nama' => '=SUM(1,1)',
            'telepon' => '+6281234567890',
            'status' => 'aktif',
        ]);
        Student::factory()->kelas(11)->create([
            'nis' => '99999',
            'nama' => 'Siswa Paket C',
            'status' => 'lulus',
            'tahun_lulus' => '2025/2026',
        ]);

        // Export dengan filter paket=B hanya mengembalikan siswa Paket B
        $response = $this->get('/siswa/export?paket=B');
        $response->assertOk()->assertDownload();

        $raw = Excel::raw(new StudentsExport(['paket' => 'B']), ExcelFormat::XLSX);
        $tmp = tempnam(sys_get_temp_dir(), 'exp').'.xlsx';
        file_put_contents($tmp, $raw);
        $spreadsheet = IOFactory::load($tmp);
        @unlink($tmp);

        $sheet = $spreadsheet->getSheet(0);
        $this->assertSame('NIS', $sheet->getCell('A1')->getValue());
        $this->assertSame('Catatan', $sheet->getCell('S1')->getValue());
        $this->assertSame(2, $sheet->getHighestDataRow());

        // Leading zero & formula prefix tersimpan sebagai STRING eksplisit
        $this->assertSame('00123', $sheet->getCell('A2')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('A2')->getDataType());
        $this->assertSame('0012345678', $sheet->getCell('B2')->getValue());
        $this->assertSame('3201234567890001', $sheet->getCell('C2')->getValue());
        $this->assertSame('=SUM(1,1)', $sheet->getCell('D2')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('D2')->getDataType());
        $this->assertSame('+6281234567890', $sheet->getCell('H2')->getValue());
        $this->assertSame('B', $sheet->getCell('N2')->getValue());
        $this->assertSame(8, $sheet->getCell('O2')->getValue());
    }

    public function test_admin_can_download_import_template(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/siswa/import/template')->assertOk()->assertDownload('template-import-siswa.xlsx');

        $raw = Excel::raw(new StudentsTemplateExport, ExcelFormat::XLSX);
        $tmp = tempnam(sys_get_temp_dir(), 'tpl').'.xlsx';
        file_put_contents($tmp, $raw);

        $readOnly = IOFactory::createReader('Xlsx')->setReadDataOnly(true)->load($tmp);
        $this->assertSame(1, $readOnly->getSheet(0)->getHighestDataRow());

        $spreadsheet = IOFactory::load($tmp);

        $this->assertSame(2, $spreadsheet->getSheetCount());
        $this->assertSame('Data Siswa', $spreadsheet->getSheet(0)->getTitle());
        $this->assertSame('Petunjuk Pengisian', $spreadsheet->getSheet(1)->getTitle());
        $this->assertSame('NIS', $spreadsheet->getSheet(0)->getCell('A1')->getValue());
        $this->assertSame('Catatan', $spreadsheet->getSheet(0)->getCell('R1')->getValue());
        $this->assertNull($spreadsheet->getSheet(0)->getCell('E2')->getValue());
        $this->assertSame(NumberFormat::FORMAT_TEXT, $spreadsheet->getSheet(0)->getStyle('B1')->getNumberFormat()->getFormatCode());
        $this->assertSame(DataValidation::TYPE_LIST, $spreadsheet->getSheet(0)->getCell('E2')->getDataValidation()->getType());
        $this->assertSame('"L,P"', $spreadsheet->getSheet(0)->getCell('E2')->getDataValidation()->getFormula1());

        // Mengunggah template kosong tanpa data harus ditolak dengan pesan ramah
        $tplFile = new UploadedFile(
            $tmp,
            'template-import-siswa.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
        $this->from('/siswa/import')
            ->post('/siswa/import', ['file' => $tplFile])
            ->assertRedirect('/siswa/import')
            ->assertSessionHas('import_errors');
        @unlink($tmp);
    }

    public function test_admin_can_import_students_from_xlsx_and_derive_paket_from_kelas(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $file = $this->makeXlsxUpload(function (Spreadsheet $ss) {
            $sheet = $ss->getActiveSheet();
            $sheet->setTitle('Data Siswa');
            $headers = [
                'NIS', 'NISN', 'NIK', 'Nama Lengkap', 'Jenis Kelamin', 'Tempat Lahir',
                'Tanggal Lahir', 'Telepon', 'Alamat', 'Nama Ayah', 'Nama Ibu', 'Nama Wali',
                'Asal Sekolah', 'Paket', 'Kelas', 'Tahun Ajaran', 'Status', 'Tahun Lulus', 'Catatan',
            ];
            $sheet->fromArray($headers, null, 'A1');

            // Baris 2: tanggal lahir sebagai Excel serial number, status kosong -> default aktif, paket palsu "C" -> dipaksa "B"
            $sheet->setCellValueExplicit('A2', '00201', DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('B2', '0012345678', DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('C2', '3201234567890001', DataType::TYPE_STRING);
            $sheet->setCellValue('D2', 'Siti Aminah');
            $sheet->setCellValue('E2', 'Perempuan');
            $sheet->setCellValue('F2', 'Bogor');
            $sheet->setCellValue('G2', ExcelDate::PHPToExcel(new \DateTime('2010-05-10')));
            $sheet->setCellValueExplicit('H2', '081234567890', DataType::TYPE_STRING);
            $sheet->setCellValue('I2', 'Jl. Mawar No. 1');
            $sheet->setCellValue('J2', 'Ahmad');
            $sheet->setCellValue('K2', 'Aminah');
            $sheet->setCellValue('N2', 'C'); // harus diabaikan untuk kelas 8
            $sheet->setCellValue('O2', 'Kelas 8');
            $sheet->setCellValue('P2', '2025/2026');
            $sheet->setCellValue('Q2', ''); // kosong -> aktif

            // Baris 3: tanggal format DD/MM/YYYY, status lulus -> auto tahun_lulus
            $sheet->setCellValue('D3', 'Budi Santoso');
            $sheet->setCellValue('E3', 'L');
            $sheet->setCellValue('F3', 'Depok');
            $sheet->setCellValue('G3', '15/08/2006');
            $sheet->setCellValue('J3', 'Slamet');
            $sheet->setCellValue('K3', 'Rini');
            $sheet->setCellValue('O3', 12);
            $sheet->setCellValue('P3', '2025/2026');
            $sheet->setCellValue('Q3', 'lulus');

            // Baris 4: baris kosong seluruhnya -> harus dilewati
            $sheet->setCellValue('A4', '   ');

            // Sheet ke-2 berisi petunjuk -> harus diabaikan oleh importer
            $guide = $ss->createSheet();
            $guide->setTitle('Petunjuk Pengisian');
            $guide->fromArray(['Nama Kolom', 'Sifat'], null, 'A1');
            $guide->fromArray(['Dummy', 'Wajib'], null, 'A2');
        });

        $this->post('/siswa/import', ['file' => $file, 'mode' => 'create'])
            ->assertRedirect('/siswa')
            ->assertSessionHas('success');

        $this->assertSame(2, Student::count());

        $siti = Student::where('nama', 'Siti Aminah')->firstOrFail();
        $this->assertSame('00201', $siti->nis);
        $this->assertSame('0012345678', $siti->nisn);
        $this->assertSame('3201234567890001', $siti->nik);
        $this->assertSame('P', $siti->jenis_kelamin);
        $this->assertSame('2010-05-10', $siti->tanggal_lahir->format('Y-m-d'));
        $this->assertSame('081234567890', $siti->telepon);
        $this->assertSame('B', $siti->paket);
        $this->assertSame(8, $siti->kelas);
        $this->assertSame('aktif', $siti->status);
        $this->assertNull($siti->tahun_lulus);

        $budi = Student::where('nama', 'Budi Santoso')->firstOrFail();
        $this->assertSame('L', $budi->jenis_kelamin);
        $this->assertSame('2006-08-15', $budi->tanggal_lahir->format('Y-m-d'));
        $this->assertSame('C', $budi->paket);
        $this->assertSame(12, $budi->kelas);
        $this->assertSame('lulus', $budi->status);
        $this->assertSame('2025/2026', $budi->tahun_lulus);
    }

    public function test_admin_can_export_edit_and_reimport_in_upsert_mode(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $existing = Student::factory()->kelas(9)->create([
            'nis' => 'S-001',
            'nisn' => '1111111111',
            'nik' => '3201111111111111',
            'nama' => 'Nama Lama',
            'tempat_lahir' => 'Bogor',
            'tanggal_lahir' => '2009-01-10',
            'nama_ayah' => 'Ayah Lama',
            'nama_ibu' => 'Ibu Lama',
            'tahun_ajaran' => '2025/2026',
            'status' => 'aktif',
        ]);

        $file = $this->makeXlsxUpload(function (Spreadsheet $ss) {
            $sheet = $ss->getActiveSheet();
            $sheet->fromArray([
                'NIS', 'NISN', 'NIK', 'Nama Lengkap', 'Jenis Kelamin', 'Tempat Lahir',
                'Tanggal Lahir', 'Nama Ayah', 'Nama Ibu', 'Kelas', 'Tahun Ajaran', 'Status',
            ], null, 'A1');

            // Update siswa existing (naik ke kelas 10 -> paket berubah B ke C)
            $sheet->setCellValueExplicit('A2', 'S-001', DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('B2', '1111111111', DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('C2', '3201111111111111', DataType::TYPE_STRING);
            $sheet->setCellValue('D2', 'Nama Baru');
            $sheet->setCellValue('E2', 'L');
            $sheet->setCellValue('F2', 'Bogor');
            $sheet->setCellValue('G2', '2009-01-10');
            $sheet->setCellValue('H2', 'Ayah Lama');
            $sheet->setCellValue('I2', 'Ibu Lama');
            $sheet->setCellValue('J2', 10);
            $sheet->setCellValue('K2', '2026/2027');
            $sheet->setCellValue('L2', 'aktif');

            // Tambah siswa baru
            $sheet->setCellValueExplicit('A3', 'S-002', DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('B3', '2222222222', DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('C3', '3202222222222222', DataType::TYPE_STRING);
            $sheet->setCellValue('D3', 'Siswa Tambahan');
            $sheet->setCellValue('E3', 'P');
            $sheet->setCellValue('F3', 'Cianjur');
            $sheet->setCellValue('G3', '2011-04-20');
            $sheet->setCellValue('H3', 'Hasan');
            $sheet->setCellValue('I3', 'Fatimah');
            $sheet->setCellValue('J3', 7);
            $sheet->setCellValue('K3', '2026/2027');
            $sheet->setCellValue('L3', 'aktif');
        });

        $this->post('/siswa/import', ['file' => $file, 'mode' => 'upsert'])
            ->assertRedirect('/siswa')
            ->assertSessionHas('success', 'Import data siswa selesai: 1 siswa ditambahkan, 1 siswa diperbarui.');

        $this->assertSame(2, Student::count());
        $existing->refresh();
        $this->assertSame('Nama Baru', $existing->nama);
        $this->assertSame(10, $existing->kelas);
        $this->assertSame('C', $existing->paket);
        $this->assertSame('2026/2027', $existing->tahun_ajaran);
    }

    public function test_admin_can_import_semicolon_csv(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $csv = implode("\n", [
            'NIS;NISN;NIK;Nama Lengkap;Jenis Kelamin;Tempat Lahir;Tanggal Lahir;Nama Ayah;Nama Ibu;Kelas;Tahun Ajaran;Status',
            'CSV-01;0098765432;3201987654321001;Rina Melati;P;Sukabumi;2010-11-05;Udin;Nani;7;2025/2026;aktif',
        ]);

        $file = UploadedFile::fake()->createWithContent('siswa.csv', $csv);

        $this->post('/siswa/import', ['file' => $file, 'mode' => 'create'])
            ->assertRedirect('/siswa')
            ->assertSessionHas('success');

        $rina = Student::where('nama', 'Rina Melati')->firstOrFail();
        $this->assertSame('0098765432', $rina->nisn);
        $this->assertSame('B', $rina->paket);
        $this->assertSame(7, $rina->kelas);
    }

    public function test_import_rejects_invalid_rows_atomically_and_reports_row_errors(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Student::factory()->create(['nik' => '3201234567890009']);

        $file = $this->makeXlsxUpload(function (Spreadsheet $ss) {
            $sheet = $ss->getActiveSheet();
            $sheet->fromArray([
                'NISN', 'NIK', 'Nama Lengkap', 'Jenis Kelamin', 'Tempat Lahir',
                'Tanggal Lahir', 'Nama Ayah', 'Nama Ibu', 'Kelas', 'Tahun Ajaran',
            ], null, 'A1');

            // Baris 2: valid sepenuhnya (harus tetap tidak tersimpan karena baris lain gagal)
            $sheet->setCellValueExplicit('A2', '1234567890', DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('B2', '3201234567890001', DataType::TYPE_STRING);
            $sheet->setCellValue('C2', 'Valid Tapi Rollback');
            $sheet->setCellValue('D2', 'L');
            $sheet->setCellValue('E2', 'Bogor');
            $sheet->setCellValue('F2', '2010-01-01');
            $sheet->setCellValue('G2', 'Ayah');
            $sheet->setCellValue('H2', 'Ibu');
            $sheet->setCellValue('I2', 7);
            $sheet->setCellValue('J2', '2025/2026');

            // Baris 3: duplikat NISN dalam file, NIK sudah ada di DB, kelas tidak valid (6), tahun ajaran tidak berurutan
            $sheet->setCellValueExplicit('A3', '1234567890', DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('B3', '3201234567890009', DataType::TYPE_STRING);
            $sheet->setCellValue('C3', 'Baris Bermasalah');
            $sheet->setCellValue('D3', 'X');
            $sheet->setCellValue('E3', 'Bogor');
            $sheet->setCellValue('F3', '2099-01-01');
            $sheet->setCellValue('G3', 'Ayah');
            $sheet->setCellValue('H3', 'Ibu');
            $sheet->setCellValue('I3', 6);
            $sheet->setCellValue('J3', '2025/2030');
        });

        $response = $this->from('/siswa/import')->post('/siswa/import', ['file' => $file, 'mode' => 'create']);
        $response->assertRedirect('/siswa/import')
            ->assertSessionHas('error')
            ->assertSessionHas('import_errors');

        // Hanya 1 student awal yang ada — baris valid tidak tersimpan sebagian
        $this->assertSame(1, Student::count());
        $this->assertNull(Student::where('nama', 'Valid Tapi Rollback')->first());

        $errors = session('import_errors');
        $this->assertGreaterThanOrEqual(5, count($errors));
        $this->assertTrue(collect($errors)->every(fn ($e) => $e['row'] === 3));
    }

    public function test_import_rejects_wrong_headers_and_dangerous_files_and_upsert_conflicts(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        // 1. File PHP menyamar jadi .csv/.xlsx atau file korup harus ditolak validasi upload
        $php = UploadedFile::fake()->createWithContent('evil.csv', '<?php system("id"); ?>');
        $this->from('/siswa/import')
            ->post('/siswa/import', ['file' => $php])
            ->assertRedirect('/siswa/import')
            ->assertSessionHasErrors('file');

        $corruptXlsx = UploadedFile::fake()->createWithContent('rusak.xlsx', 'not-a-valid-zip-spreadsheet');
        $this->from('/siswa/import')
            ->post('/siswa/import', ['file' => $corruptXlsx])
            ->assertRedirect('/siswa/import')
            ->assertSessionHasErrors('file');

        // 2. File Excel dengan header tidak sesuai template
        $wrongHeader = $this->makeXlsxUpload(function (Spreadsheet $ss) {
            $sheet = $ss->getActiveSheet();
            $sheet->fromArray(['Kode Barang', 'Harga'], null, 'A1');
            $sheet->fromArray(['BRG-1', 10000], null, 'A2');
        });
        $this->from('/siswa/import')
            ->post('/siswa/import', ['file' => $wrongHeader])
            ->assertRedirect('/siswa/import')
            ->assertSessionHas('import_errors');

        // 3. Konflik upsert: NIS cocok ke siswa A, NIK cocok ke siswa B
        Student::factory()->create(['nis' => 'A-01', 'nik' => '3201000000000001']);
        Student::factory()->create(['nis' => 'B-02', 'nik' => '3201000000000002']);

        $conflictFile = $this->makeXlsxUpload(function (Spreadsheet $ss) {
            $sheet = $ss->getActiveSheet();
            $sheet->fromArray([
                'NIS', 'NIK', 'Nama Lengkap', 'Jenis Kelamin', 'Tempat Lahir',
                'Tanggal Lahir', 'Nama Ayah', 'Nama Ibu', 'Kelas', 'Tahun Ajaran',
            ], null, 'A1');
            $sheet->setCellValueExplicit('A2', 'A-01', DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('B2', '3201000000000002', DataType::TYPE_STRING);
            $sheet->setCellValue('C2', 'Konflik');
            $sheet->setCellValue('D2', 'L');
            $sheet->setCellValue('E2', 'Bogor');
            $sheet->setCellValue('F2', '2010-01-01');
            $sheet->setCellValue('G2', 'Ayah');
            $sheet->setCellValue('H2', 'Ibu');
            $sheet->setCellValue('I2', 7);
            $sheet->setCellValue('J2', '2025/2026');
        });

        $this->from('/siswa/import')
            ->post('/siswa/import', ['file' => $conflictFile, 'mode' => 'upsert'])
            ->assertRedirect('/siswa/import')
            ->assertSessionHas('import_errors');
    }
}
