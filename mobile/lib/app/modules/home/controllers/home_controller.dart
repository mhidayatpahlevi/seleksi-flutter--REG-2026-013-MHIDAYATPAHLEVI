import 'dart:async';

import 'package:flutter/material.dart';
import 'package:get/get.dart';

import '../../../data/presensi_api.dart';

enum HomeSection { home, history, profile, detail }

class HomeController extends GetxController with WidgetsBindingObserver {
  HomeController(this.api);
  final PresensiApi api;
  final email = TextEditingController();
  final password = TextEditingController();
  final hidden = true.obs;
  final busy = false.obs;
  final loggedIn = false.obs;
  final profile = Rxn<Json>();
  final today = Rxn<Json>();
  final historyMonth = Rxn<DateTime>();
  final pastRecords = <Json>[].obs;
  final historyError = ''.obs;

  Future<void> loadMonth(DateTime month) async {
    if (busy.value) return;
    final current = clock.value;
    historyError.value = '';
    pastRecords.clear();
    if (!month.isBefore(DateTime.utc(current.year, current.month))) {
      historyMonth.value = null;
      return;
    }
    historyMonth.value = month;
    busy.value = true;
    try {
      final key = month.toIso8601String().substring(0, 7);
      final response = await api.call('presensi?bulan=$key');
      pastRecords.assignAll((response['data'] as List).cast<Json>());
    } on ApiError catch (e) {
      if (e.expired) {
        _clear();
        error.value = e.message;
      } else {
        historyError.value = e.message;
      }
    } catch (_) {
      historyError.value = 'Riwayat tidak dapat dimuat.';
    } finally {
      busy.value = false;
    }
  }

  final error = ''.obs;
  final notice = ''.obs;
  final clock = DateTime.now().toUtc().add(const Duration(hours: 7)).obs;
  final section = HomeSection.home.obs;
  Timer? ticker;
  Duration offset = Duration.zero;
  DateTime get wib =>
      DateTime.now().toUtc().add(offset).add(const Duration(hours: 7));

  @override
  void onInit() {
    super.onInit();
    WidgetsBinding.instance.addObserver(this);
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed && loggedIn.value) reload();
  }

  Future<void> _run(Future<void> Function() task, {bool saving = false}) async {
    if (busy.value) return;
    busy.value = true;
    error.value = '';
    notice.value = '';
    try {
      await task();
    } catch (e) {
      if (e is ApiError && e.expired) _clear();
      final message = e is ApiError
          ? e.message
          : 'Tidak dapat memuat data. Silakan coba lagi.';
      error.value = saving && loggedIn.value
          ? '$message Perbarui status sebelum mencoba lagi.'
          : message;
    } finally {
      busy.value = false;
    }
  }

  Future<void> login() => _run(() async {
    if (!GetUtils.isEmail(email.text.trim()) || password.text.isEmpty) {
      throw const ApiError('Masukkan email dan kata sandi yang valid.');
    }
    final response = await api.call(
      'login',
      body: {'email': email.text.trim(), 'password': password.text},
    );
    api.token = response['token'] as String;
    password.clear();
    hidden.value = true;
    loggedIn.value = true;
    await _load();
  });

  Future<void> reload() => _run(_load);

  Future<void> _load() async {
    ticker?.cancel();
    today.value = null;
    final user = await api.call('me');
    profile.value = user['data'] as Json;
    final result = await api.call('presensi/hari-ini');
    final server = DateTime.tryParse(result['waktu_server'] ?? '');
    if (server != null) offset = server.difference(DateTime.now());
    clock.value = wib;
    today.value = result;
    ticker?.cancel();
    ticker = Timer.periodic(const Duration(seconds: 1), (_) {
      final next = wib;
      if (!DateUtils.isSameDay(clock.value, next)) {
        if (!busy.value) reload();
      } else if (clock.value.minute != next.minute) {
        clock.value = next;
      }
    });
  }

  Future<void> attend() async {
    final action = today.value?['aksi'];
    if (action != 'masuk' && action != 'pulang') return;
    await _run(() async {
      final snapshot = today.value!;
      today.value = null;
      final result = await api.call('presensi/$action', body: {});
      final row = result['data'] as Json;
      final history = (snapshot['riwayat_bulan_ini'] as List? ?? []).where(
        (item) => item['tanggal'] != row['tanggal'],
      );
      today.value = {
        ...snapshot,
        ...result,
        'riwayat_bulan_ini': [row, ...history],
      };
      notice.value = 'Absen $action berhasil dicatat.';
    }, saving: true);
  }

  Future<void> logout() => _run(() async {
    try {
      await api.call('logout', body: {});
    } finally {
      _clear();
    }
  });

  void _clear() {
    ticker?.cancel();
    historyMonth.value = null;
    pastRecords.clear();
    historyError.value = '';
    section.value = HomeSection.home;
    api.token = null;
    loggedIn.value = false;
    profile.value = null;
    today.value = null;
    email.clear();
    password.clear();
  }

  @override
  void onClose() {
    ticker?.cancel();
    WidgetsBinding.instance.removeObserver(this);
    email.dispose();
    password.dispose();
    super.onClose();
  }
}
