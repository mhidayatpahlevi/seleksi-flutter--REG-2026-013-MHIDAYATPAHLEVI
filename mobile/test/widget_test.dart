import 'package:epresensi/app/data/presensi_api.dart';
import 'package:epresensi/app/modules/home/controllers/home_controller.dart';
import 'package:epresensi/app/modules/home/views/home_view.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:get/get.dart';

class FakeApi extends PresensiApi {
  String? action = 'masuk';
  bool fail = false;
  @override
  Future<Json> call(String path, {Json? body}) async {
    if (path == 'login') {
      if (body?['password'] != 'test') {
        throw const ApiError('Email atau kata sandi salah.');
      }
      return {'token': 'abc'};
    }
    expect(token, 'abc');
    if (path == 'me') {
      return {
        'data': {
          'nama': 'Sari',
          'nip': '001',
          'jabatan': 'Staf',
          'nama_unit': 'TI',
          'email': 'sari@example.org',
        },
      };
    }
    if (path == 'logout') return {};
    if (path == 'presensi?bulan=2025-12') {
      return {
        'data': [
          {
            'tanggal': '2025-12-31',
            'jam_masuk': '2025-12-31T01:25:00Z',
            'jam_pulang': '2025-12-31T08:30:00Z',
            'status': 'terlambat',
            'pulang_awal': true,
          },
          {
            'tanggal': '2025-12-30',
            'jam_masuk': '2025-12-30T00:55:00Z',
            'jam_pulang': '2025-12-30T09:05:00Z',
            'status': 'hadir',
          },
          {
            'tanggal': '2025-12-29',
            'jam_masuk': '2025-12-29T00:58:00Z',
            'jam_pulang': null,
            'status': 'hadir',
          },
        ],
      };
    }
    if (body != null) {
      expect(path, 'presensi/$action');
      if (fail) throw const ApiError('Koneksi gagal.');
      action = action == 'masuk' ? 'pulang' : null;
    }
    final row = action == 'masuk'
        ? null
        : {
            'tanggal': '2026-01-01',
            'jam_masuk': '2026-01-01T01:00:00Z',
            'jam_pulang': action == null ? '2026-01-01T09:00:00Z' : null,
            'status': 'hadir',
          };
    return {
      'aksi': action,
      'jadwal': {'masuk': '08:00', 'pulang': '16:00'},
      'waktu_server': '2026-01-01T09:45:10+07:00',
      'riwayat_bulan_ini': [?row],
      'data': row,
    };
  }
}

void main() {
  testWidgets('Login, profil, pemulihan koneksi, masuk, pulang dan keluar', (
    tester,
  ) async {
    await tester.binding.setSurfaceSize(const Size(390, 844));
    addTearDown(() => tester.binding.setSurfaceSize(null));
    final api = FakeApi();
    Get.put(HomeController(api));
    await tester.pumpWidget(const GetMaterialApp(home: HomeView()));
    Future<void> tap(String label) async {
      final target = find.text(label);
      await tester.ensureVisible(target);
      await tester.tap(target);
      await tester.pumpAndSettle();
    }

    expect(find.text('Selamat datang'), findsOneWidget);
    final passwordField = find.byType(TextField).last;
    expect(tester.widget<TextField>(passwordField).obscureText, isTrue);
    await tester.tap(find.byTooltip('Tampilkan'));
    await tester.pumpAndSettle();
    expect(tester.widget<TextField>(passwordField).obscureText, isFalse);
    await tester.tap(find.byTooltip('Sembunyikan'));
    await tester.pumpAndSettle();
    await tester.enterText(find.byType(TextField).first, 'sari@example.org');
    await tester.enterText(find.byType(TextField).last, 'salah');
    await tap('Masuk');
    expect(find.text('Email atau kata sandi salah.'), findsOneWidget);
    await tester.enterText(find.byType(TextField).last, 'test');
    await tap('Masuk');
    expect(find.text('Halo, Sari'), findsOneWidget);
    expect(find.text('NIP 001'), findsOneWidget);
    await tap('Riwayat Absen');
    expect(find.text('Belum ada presensi bulan ini.'), findsOneWidget);
    await tap('Home');
    api.fail = true;
    await tap('Absen Masuk');
    api.fail = false;
    await tap('Perbarui status');
    await tap('Absen Masuk');
    expect(find.text('08:00'), findsOneWidget);
    await tester.ensureVisible(find.text('Hadir').first);
    await tester.tap(find.text('Hadir').first);
    await tester.pumpAndSettle();
    expect(find.text('Sisa Durasi Kerja'), findsOneWidget);
    expect(find.text('06 : 15'), findsOneWidget);
    await tester.tap(find.byTooltip('Kembali'));
    await tester.pumpAndSettle();
    await tap('Absen Pulang');
    expect(find.text('16:00'), findsOneWidget);
    expect(find.text('Presensi hari ini selesai'), findsOneWidget);
    expect(find.text('Absen Pulang'), findsNothing);
    await tap('Lihat Semua');
    expect(find.text('Riwayat Absensi'), findsOneWidget);
    expect(find.text('Durasi 8 jam 0 menit'), findsOneWidget);
    await tester.tap(find.byTooltip('Bulan sebelumnya'));
    await tester.pumpAndSettle();
    expect(find.text('Desember 2025'), findsWidgets);
    expect(find.text('3 hari hadir'), findsOneWidget);
    expect(find.text('Durasi 7 jam 5 menit'), findsOneWidget);
    expect(find.text('Terlambat'), findsOneWidget);
    expect(find.text('Pulang awal'), findsOneWidget);
    await tester.tap(find.byTooltip('Bulan berikutnya'));
    await tester.pumpAndSettle();
    expect(find.text('1 hari hadir'), findsOneWidget);
    expect(
      tester
          .widget<BottomNavigationBar>(find.byType(BottomNavigationBar))
          .currentIndex,
      1,
    );
    await tap('Profil');
    expect(find.text('Profil pegawai'), findsOneWidget);
    expect(find.text('sari@example.org'), findsOneWidget);
    expect(find.text('Staf'), findsOneWidget);
    expect(find.text('TI'), findsOneWidget);
    await tap('Kartu pegawai');
    expect(find.text('NIP'), findsOneWidget);
    await tap('Tutup');
    await tap('Jam kerja');
    expect(find.text('Presensi selesai'), findsOneWidget);
    await tap('Profil');
    await tap('Keluar');
    await tester.pumpAndSettle();
    expect(find.text('Masuk'), findsOneWidget);
    expect(api.token, isNull);
    Get.reset();
  });
}
