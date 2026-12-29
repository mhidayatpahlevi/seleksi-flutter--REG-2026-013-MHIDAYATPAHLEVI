import 'package:epresensi/app/data/presensi_api.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  test('Siklus presensi pada server uji Laravel lokal', () async {
    final api = PresensiApi();
    expect(api.base, 'http://127.0.0.1:8027/api/v1');
    final login = await api.call(
      'login',
      body: {'email': 'contoh@example.org', 'password': 'ContohTest12345'},
    );
    api.token = login['token'];
    expect((await api.call('me'))['data']['nip'], '001');
    expect((await api.call('presensi/hari-ini'))['aksi'], 'masuk');
    expect((await api.call('presensi/masuk', body: {}))['aksi'], 'pulang');
    expect((await api.call('presensi/pulang', body: {}))['aksi'], isNull);
    await api.call('logout', body: {});
    await expectLater(api.call('me'), throwsA(isA<ApiError>()));
  }, skip: !const bool.fromEnvironment('TEST_LOCAL_LARAVEL'));
}
