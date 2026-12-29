import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:get/get.dart';

import '../../../data/presensi_api.dart';
import '../controllers/home_controller.dart';
import 'profile_view.dart';

part 'attendance_history.dart';

const _ink = Color(0xff212835),
    _muted = Color(0xff657181),
    _orange = Color(0xffff961c),
    _teal = Color(0xff008f95);
const _shadow = BoxShadow(
  color: Color(0x150f2940),
  blurRadius: 16,
  offset: Offset(0, 5),
);
const _title = TextStyle(
  fontSize: 18,
  fontWeight: FontWeight.w700,
  color: _ink,
);
const _small = TextStyle(fontSize: 13, color: _muted);
const _months = [
  'Januari',
  'Februari',
  'Maret',
  'April',
  'Mei',
  'Juni',
  'Juli',
  'Agustus',
  'September',
  'Oktober',
  'November',
  'Desember',
];
const _days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
String _two(int v) => v.toString().padLeft(2, '0');
String _date(DateTime d) =>
    '${_days[d.weekday - 1]}, ${d.day} ${_months[d.month - 1]} ${d.year}';
String _hm(DateTime d) => '${_two(d.hour)}:${_two(d.minute)}';
String _stamp(String? value) {
  final parsed = DateTime.tryParse(value ?? '');
  return parsed == null
      ? '--:--'
      : _hm(parsed.toUtc().add(const Duration(hours: 7)));
}

class Dashboard extends GetView<HomeController> {
  const Dashboard({super.key});
  @override
  Widget build(BuildContext context) => Obx(() {
    final page = controller.section.value;
    final user = controller.profile.value;
    final state = controller.today.value;
    final now = controller.clock.value;
    final busy = controller.busy.value;
    final history = (state?['riwayat_bulan_ini'] as List? ?? []).cast<Json>();
    final row = state?['data'] as Json?;
    final schedule = state?['jadwal'] as Json?;
    final main = page == HomeSection.home;
    return PopScope(
      canPop: main,
      onPopInvokedWithResult: (done, _) {
        if (!done) controller.section.value = HomeSection.home;
      },
      child: Scaffold(
        backgroundColor: const Color(0xfff1f3f7),
        bottomNavigationBar: Material(
          color: Colors.white,
          elevation: 0,
          shape: const Border(top: BorderSide(color: Color(0xffe4e9ef))),
          child: SafeArea(
            top: false,
            child: Center(
              heightFactor: 1,
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 560),
                child: BottomNavigationBar(
                  type: BottomNavigationBarType.fixed,
                  currentIndex: page == HomeSection.detail ? 0 : page.index,
                  onTap: (index) =>
                      controller.section.value = HomeSection.values[index],
                  backgroundColor: Colors.white,
                  elevation: 0,
                  selectedItemColor: const Color(0xff007e83),
                  unselectedItemColor: _muted,
                  selectedFontSize: 12,
                  unselectedFontSize: 12,
                  selectedLabelStyle: const TextStyle(
                    fontWeight: FontWeight.w700,
                  ),
                  items: const [
                    BottomNavigationBarItem(
                      icon: Icon(Icons.home_outlined),
                      activeIcon: Icon(Icons.home_rounded),
                      label: 'Home',
                    ),
                    BottomNavigationBarItem(
                      icon: Icon(Icons.calendar_month_outlined),
                      activeIcon: Icon(Icons.calendar_month_rounded),
                      label: 'Riwayat Absen',
                    ),
                    BottomNavigationBarItem(
                      icon: Icon(Icons.person_outline_rounded),
                      activeIcon: Icon(Icons.person_rounded),
                      label: 'Profil',
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
        body: Align(
          alignment: Alignment.topCenter,
          child: ConstrainedBox(
            constraints: BoxConstraints(
              maxWidth: 560,
              minHeight: MediaQuery.sizeOf(context).height,
            ),
            child: page == HomeSection.profile
                ? const ProfileView()
                : page == HomeSection.history
                ? const _HistoryPage()
                : ColoredBox(
                    color: Colors.white,
                    child: RefreshIndicator(
                      onRefresh: controller.reload,
                      child: SingleChildScrollView(
                        key: PageStorageKey(page),
                        physics: const AlwaysScrollableScrollPhysics(),
                        child: Stack(
                          children: [
                            if (main)
                              const Positioned(
                                top: 0,
                                left: 0,
                                right: 0,
                                height: 230,
                                child: CustomPaint(painter: _Waves()),
                              ),
                            SafeArea(
                              child: Padding(
                                padding: const EdgeInsets.fromLTRB(
                                  18,
                                  20,
                                  18,
                                  28,
                                ),
                                child: Column(
                                  crossAxisAlignment:
                                      CrossAxisAlignment.stretch,
                                  children: [
                                    _profile(user, main, busy),
                                    const SizedBox(height: 22),
                                    if (busy)
                                      const LinearProgressIndicator(
                                        color: _teal,
                                      ),
                                    if (controller.error.isNotEmpty)
                                      Container(
                                        padding: const EdgeInsets.all(14),
                                        color: Colors.white,
                                        child: Text(
                                          controller.error.value,
                                          style: const TextStyle(
                                            color: Colors.red,
                                          ),
                                        ),
                                      ),
                                    if (state == null && !busy)
                                      FilledButton(
                                        onPressed: controller.reload,
                                        child: const Text('Perbarui status'),
                                      ),
                                    if (state != null && main) ...[
                                      _attendance(state, now, busy),
                                      if (controller.notice.isNotEmpty)
                                        Padding(
                                          padding: const EdgeInsets.only(
                                            top: 10,
                                          ),
                                          child: Text(
                                            controller.notice.value,
                                            style: const TextStyle(
                                              color: _teal,
                                            ),
                                            textAlign: TextAlign.center,
                                          ),
                                        ),
                                      const SizedBox(height: 26),
                                      const Text(
                                        'Rekap Kehadiran Anda',
                                        style: _title,
                                      ),
                                      const SizedBox(height: 4),
                                      Text(
                                        '${_months[now.month - 1]} ${now.year}',
                                        style: _small,
                                      ),
                                      const SizedBox(height: 14),
                                      _summary(history),
                                      const SizedBox(height: 26),
                                      _schedule(schedule, row),
                                      const SizedBox(height: 14),
                                      Row(
                                        children: [
                                          const Expanded(
                                            child: Text(
                                              'Riwayat Absensi',
                                              style: _title,
                                            ),
                                          ),
                                          TextButton(
                                            onPressed: () {
                                              controller.historyMonth.value =
                                                  null;
                                              controller.section.value =
                                                  HomeSection.history;
                                            },
                                            child: const Text(
                                              'Lihat Semua',
                                              style: TextStyle(
                                                color: Color(0xffb95600),
                                              ),
                                            ),
                                          ),
                                        ],
                                      ),
                                      if (history.isEmpty)
                                        const _EmptyHistory()
                                      else
                                        for (final item in history.take(3))
                                          _AttendanceCard(item),
                                    ],
                                    if (state != null &&
                                        page == HomeSection.detail) ...[
                                      Text(
                                        _date(now),
                                        textAlign: TextAlign.end,
                                        style: _small,
                                      ),
                                      const SizedBox(height: 18),
                                      Row(
                                        children: [
                                          _timeBox(
                                            'Waktu Hadir',
                                            row?['jam_masuk'],
                                          ),
                                          const SizedBox(width: 12),
                                          _timeBox(
                                            'Waktu Pulang',
                                            row?['jam_pulang'],
                                          ),
                                        ],
                                      ),
                                      const SizedBox(height: 28),
                                      _schedule(schedule, row),
                                      const SizedBox(height: 36),
                                      _remaining(now, schedule, row),
                                    ],
                                  ],
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
          ),
        ),
      ),
    );
  });

  Widget _profile(Json? user, bool main, bool busy) {
    final color = main ? Colors.white : _ink;
    final name = user?['nama'] as String? ?? 'Pegawai';
    return Row(
      children: [
        if (!main)
          IconButton(
            onPressed: () => controller.section.value = HomeSection.home,
            tooltip: 'Kembali',
            icon: const Icon(Icons.arrow_back_rounded),
          ),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                'Halo, $name',
                style: _title.copyWith(color: color, fontSize: 20),
              ),
              const SizedBox(height: 4),
              Text(
                user?['nama_unit'] ?? '',
                style: TextStyle(color: color, fontWeight: FontWeight.w500),
              ),
              if (user != null)
                Text(
                  "NIP ${user['nip']}",
                  style: TextStyle(color: color, fontSize: 12),
                ),
            ],
          ),
        ),
        const SizedBox(width: 6),
        PopupMenuButton<String>(
          tooltip: 'Profil pegawai',
          onSelected: (value) {
            if (value == 'logout') {
              controller.logout();
            } else {
              controller.reload();
            }
          },
          itemBuilder: (_) => [
            if (user != null)
              PopupMenuItem(
                enabled: false,
                child: Text(
                  "${user['jabatan']}\n${user['email']}",
                  style: _small,
                ),
              ),
            PopupMenuItem(
              value: 'refresh',
              enabled: !busy,
              child: const Text('Perbarui'),
            ),
            PopupMenuItem(
              value: 'logout',
              enabled: !busy,
              child: const Text('Keluar'),
            ),
          ],
          child: CircleAvatar(
            radius: 26,
            backgroundColor: Colors.white,
            child: CircleAvatar(
              radius: 24,
              backgroundColor: const Color(0xffffe4b4),
              child: Text(
                name.isEmpty ? '?' : name.characters.first.toUpperCase(),
                style: const TextStyle(
                  color: Color(0xff914004),
                  fontSize: 22,
                  fontWeight: FontWeight.bold,
                ),
              ),
            ),
          ),
        ),
      ],
    );
  }

  Widget _attendance(Json state, DateTime now, bool busy) {
    final row = state['data'];
    final action = state['aksi'];
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        boxShadow: const [_shadow],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          InkWell(
            onTap: () => controller.section.value = HomeSection.detail,
            child: Column(
              children: [
                Row(
                  children: [
                    Expanded(child: Text(_date(now), style: _small)),
                    Text(_hm(now), style: _small),
                    const Icon(Icons.chevron_right, size: 18, color: _muted),
                  ],
                ),
                const SizedBox(height: 19),
                Row(
                  children: [
                    _stampBox('Hadir', row?['jam_masuk']),
                    const SizedBox(width: 10),
                    _stampBox('Pulang', row?['jam_pulang']),
                  ],
                ),
                const SizedBox(height: 18),
              ],
            ),
          ),
          if (action == 'masuk' || action == 'pulang')
            FilledButton(
              onPressed: busy ? null : controller.attend,
              style: FilledButton.styleFrom(
                backgroundColor: _teal,
                minimumSize: const Size(0, 48),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(10),
                ),
              ),
              child: Text(
                action == 'masuk' ? 'Absen Masuk' : 'Absen Pulang',
                style: const TextStyle(
                  fontWeight: FontWeight.w700,
                  fontSize: 16,
                ),
              ),
            )
          else
            const Text(
              'Presensi hari ini selesai',
              textAlign: TextAlign.center,
              style: TextStyle(color: _teal, fontWeight: FontWeight.w700),
            ),
        ],
      ),
    );
  }

  Widget _stampBox(String label, String? value) => Expanded(
    child: Row(
      children: [
        Container(
          padding: const EdgeInsets.all(8),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(10),
            color: value == null
                ? const Color(0xfff2f4f7)
                : const Color(0xfffff1df),
          ),
          child: Icon(
            Icons.check_circle_rounded,
            color: value == null ? Colors.blueGrey.shade200 : _orange,
          ),
        ),
        const SizedBox(width: 8),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(label, style: _small),
              FittedBox(
                child: Text(
                  _stamp(value),
                  style: _title.copyWith(
                    fontSize: 26,
                    color: value == null ? _muted : _ink,
                  ),
                ),
              ),
            ],
          ),
        ),
      ],
    ),
  );
  Widget _timeBox(String label, String? value) {
    final color = value == null ? _muted : Colors.white;
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 20),
        decoration: BoxDecoration(
          color: value == null
              ? const Color(0xfff1f3f6)
              : const Color(0xff008c77),
          borderRadius: BorderRadius.circular(14),
        ),
        child: Column(
          children: [
            Icon(Icons.schedule, color: color),
            const SizedBox(height: 6),
            Text(label, style: TextStyle(color: color)),
            Text(
              _stamp(value),
              style: _title.copyWith(color: color, fontSize: 23),
            ),
          ],
        ),
      ),
    );
  }

  Widget _summary(List<Json> history) {
    final stats = [
      ('Hadir', Icons.event_available_rounded, _teal, history.length),
      (
        'Lengkap',
        Icons.assignment_turned_in_rounded,
        const Color(0xff426dcc),
        history.where((r) => r['jam_pulang'] != null).length,
      ),
      (
        'Terlambat',
        Icons.alarm_rounded,
        const Color(0xffdb5749),
        history.where((r) => r['status'] == 'terlambat').length,
      ),
      (
        'Pulang awal',
        Icons.timelapse_rounded,
        const Color(0xff9356c5),
        history
            .where((r) => r['pulang_awal'] == true || r['pulang_awal'] == 1)
            .length,
      ),
    ];
    return Row(
      children: [
        for (final s in stats)
          Expanded(
            child: Container(
              margin: const EdgeInsets.symmetric(horizontal: 3),
              padding: const EdgeInsets.fromLTRB(3, 14, 3, 12),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(12),
                boxShadow: const [_shadow],
              ),
              child: Column(
                children: [
                  Badge(
                    label: Text('${s.$4}'),
                    backgroundColor: const Color(0xffd8f6f4),
                    textColor: const Color(0xff006c70),
                    child: Icon(s.$2, size: 30, color: s.$3),
                  ),
                  const SizedBox(height: 10),
                  FittedBox(
                    child: Text(
                      s.$1,
                      style: const TextStyle(
                        fontWeight: FontWeight.w600,
                        fontSize: 12,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
      ],
    );
  }

  Widget _schedule(Json? schedule, Json? row) {
    final start = schedule?['masuk'] as String?;
    final end = (row?['jadwal_pulang'] ?? schedule?['pulang']) as String?;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        const Text('Jam Kerja', style: _title),
        const SizedBox(height: 12),
        Container(
          padding: const EdgeInsets.symmetric(vertical: 16),
          decoration: BoxDecoration(
            color: const Color(0xfff5f6f8),
            borderRadius: BorderRadius.circular(14),
          ),
          child: Row(
            children: [
              _shift('Masuk', start, Icons.work_history_rounded),
              const SizedBox(height: 38, child: VerticalDivider()),
              _shift('Pulang', end, Icons.work_rounded),
            ],
          ),
        ),
      ],
    );
  }

  Widget _shift(String label, String? time, IconData icon) => Expanded(
    child: Column(
      children: [
        Icon(icon, color: _orange),
        const SizedBox(height: 4),
        Text(
          "${time?.substring(0, 5) ?? '--:--'} WIB",
          style: const TextStyle(fontWeight: FontWeight.w700),
        ),
        Text(label, style: _small),
      ],
    ),
  );

  Widget _remaining(DateTime now, Json? schedule, Json? row) {
    final end = (row?['jadwal_pulang'] ?? schedule?['pulang']) as String?;
    if (end == null) return const Text('Jadwal belum tersedia.');
    final target = DateTime.utc(
      now.year,
      now.month,
      now.day,
      int.parse(end.substring(0, 2)),
      int.parse(end.substring(3, 5)),
    );
    final start = DateTime.tryParse(row?['jam_masuk'] ?? '')
        ?.toUtc()
        .add(const Duration(hours: 7));
    final remaining = row?['jam_pulang'] != null
        ? 0
        : math.max(0, (target.difference(now).inMilliseconds / 60000).ceil());
    final duration = start == null ? 0 : target.difference(start).inMinutes;
    final progress = remaining == 0
        ? 1.0
        : duration <= 0
        ? 0.0
        : (1 - remaining / duration).clamp(0.0, 1.0);
    return Column(
      children: [
        Text(
          row?['jam_pulang'] != null
              ? 'Presensi selesai'
              : start == null
              ? 'Menuju jam pulang'
              : 'Sisa Durasi Kerja',
          style: _title,
        ),
        const SizedBox(height: 26),
        SizedBox.square(
          dimension: 224,
          child: Stack(
            alignment: Alignment.center,
            children: [
              Positioned.fill(
                child: CircularProgressIndicator(
                  value: progress,
                  color: _orange,
                  strokeWidth: 11,
                  strokeCap: StrokeCap.round,
                  backgroundColor: const Color(0xfffff2e0),
                ),
              ),
              Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const Icon(Icons.schedule_rounded, size: 34),
                  Text(
                    '${_two(remaining ~/ 60)} : ${_two(remaining % 60)}',
                    style: _title.copyWith(fontSize: 36),
                  ),
                  const Text('Jam          Menit', style: _small),
                ],
              ),
            ],
          ),
        ),
      ],
    );
  }
}

class _Waves extends CustomPainter {
  const _Waves();
  @override
  void paint(Canvas canvas, Size size) {
    final w = size.width, h = size.height;
    canvas.drawRect(
      Offset.zero & size,
      Paint()
        ..shader = const LinearGradient(
          colors: [Color(0xffad4300), Color(0xffffa21b)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ).createShader(Offset.zero & size),
    );
    canvas.drawPath(
      Path()
        ..lineTo(0, h * .55)
        ..cubicTo(w * .37, h * .75, w * .64, -h * .16, w, h * .24)
        ..lineTo(w, 0)
        ..close(),
      Paint()..color = const Color(0x24ffffff),
    );
    canvas.drawPath(
      Path()
        ..lineTo(0, h * .4)
        ..cubicTo(w * .4, h * .69, w * .63, -h * .25, w, h * .14)
        ..lineTo(w, 0)
        ..close(),
      Paint()..color = const Color(0x16ffffff),
    );
  }

  @override
  bool shouldRepaint(_Waves oldDelegate) => false;
}
