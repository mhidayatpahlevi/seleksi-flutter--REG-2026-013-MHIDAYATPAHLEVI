part of 'dashboard.dart';

class _HistoryPage extends GetView<HomeController> {
  const _HistoryPage();

  @override
  Widget build(BuildContext context) => Obx(() {
    final current = controller.clock.value;
    final selected = controller.historyMonth.value;
    final month = selected ?? DateTime.utc(current.year, current.month);
    final busy = controller.busy.value;
    final error = selected == null
        ? controller.error.value
        : controller.historyError.value;
    final rows = selected == null
        ? (controller.today.value?['riwayat_bulan_ini'] as List? ?? [])
              .cast<Json>()
        : controller.pastRecords.toList();
    Future<void> refresh() =>
        selected == null ? controller.reload() : controller.loadMonth(selected);
    void shift(int by) =>
        controller.loadMonth(DateTime.utc(month.year, month.month + by));
    return DecoratedBox(
      decoration: const BoxDecoration(
        gradient: LinearGradient(
          begin: Alignment.topRight,
          end: Alignment.bottomLeft,
          colors: [
            Color(0xffffdec4),
            Color(0xfffff9f4),
            Color(0xffeff6f6),
            Color(0xfff6f7fa),
          ],
          stops: [0, .23, .56, 1],
        ),
      ),
      child: SafeArea(
        bottom: false,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(18, 14, 18, 12),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  IconButton.filled(
                    tooltip: 'Kembali',
                    onPressed: () =>
                        controller.section.value = HomeSection.home,
                    style: IconButton.styleFrom(
                      backgroundColor: Colors.white,
                      foregroundColor: _ink,
                    ),
                    icon: const Icon(Icons.arrow_back_rounded, size: 22),
                  ),
                  const SizedBox(height: 12),
                  const Text(
                    'Riwayat Absensi',
                    style: TextStyle(
                      fontSize: 26,
                      fontWeight: FontWeight.w700,
                      color: _ink,
                      letterSpacing: -.6,
                    ),
                  ),
                  const SizedBox(height: 16),
                  Material(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    child: Row(
                      children: [
                        IconButton(
                          tooltip: 'Bulan sebelumnya',
                          onPressed: busy ? null : () => shift(-1),
                          icon: const Icon(Icons.chevron_left_rounded),
                        ),
                        Expanded(
                          child: Row(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              const Icon(
                                Icons.calendar_month_rounded,
                                color: Color(0xffe97612),
                                size: 20,
                              ),
                              const SizedBox(width: 8),
                              Flexible(
                                child: Text(
                                  '${_months[month.month - 1]} ${month.year}',
                                  style: const TextStyle(
                                    fontWeight: FontWeight.w700,
                                    color: _ink,
                                    fontSize: 16,
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ),
                        IconButton(
                          tooltip: 'Bulan berikutnya',
                          onPressed: busy || selected == null
                              ? null
                              : () => shift(1),
                          icon: const Icon(Icons.chevron_right_rounded),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 16),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(
                        busy
                            ? 'Memuat riwayat…'
                            : error.isNotEmpty
                            ? 'Riwayat tidak tersedia'
                            : '${rows.length} hari hadir',
                        style: const TextStyle(
                          color: _ink,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                      const Text('Waktu WIB', style: _small),
                    ],
                  ),
                ],
              ),
            ),
            Expanded(
              child: RefreshIndicator(
                onRefresh: refresh,
                child: ListView.builder(
                  key: ValueKey(month),
                  padding: const EdgeInsets.fromLTRB(18, 2, 18, 12),
                  physics: const AlwaysScrollableScrollPhysics(),
                  itemCount: busy || error.isNotEmpty || rows.isEmpty
                      ? 1
                      : rows.length,
                  itemBuilder: (_, index) {
                    if (busy) {
                      return const LinearProgressIndicator(color: _teal);
                    }
                    if (error.isNotEmpty) {
                      return Column(
                        children: [
                          Text(error),
                          TextButton(
                            onPressed: refresh,
                            child: const Text('Coba lagi'),
                          ),
                        ],
                      );
                    }
                    if (rows.isEmpty) return const _EmptyHistory();
                    return _AttendanceCard(rows[index]);
                  },
                ),
              ),
            ),
          ],
        ),
      ),
    );
  });
}

class _EmptyHistory extends StatelessWidget {
  const _EmptyHistory();
  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.symmetric(vertical: 32, horizontal: 12),
    decoration: BoxDecoration(
      color: Colors.white,
      borderRadius: BorderRadius.circular(18),
    ),
    child: const Column(
      children: [
        Icon(Icons.event_note_rounded, size: 38, color: _teal),
        SizedBox(height: 10),
        Text('Belum ada presensi bulan ini.', style: _small),
      ],
    ),
  );
}

class _AttendanceCard extends StatelessWidget {
  const _AttendanceCard(this.record);
  final Json record;

  @override
  Widget build(BuildContext context) {
    final date = DateTime.parse(record['tanggal']);
    final start = DateTime.tryParse(record['jam_masuk'] ?? '');
    final end = DateTime.tryParse(record['jam_pulang'] ?? '');
    final late = record['status'] == 'terlambat';
    final early = record['pulang_awal'] == true || record['pulang_awal'] == 1;
    final duration = start != null && end != null
        ? end.difference(start)
        : null;
    return Card(
      color: Colors.white,
      surfaceTintColor: Colors.transparent,
      elevation: 1.5,
      shadowColor: const Color(0x300e3b44),
      margin: const EdgeInsets.only(bottom: 14, top: 2),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(19),
        side: const BorderSide(color: Color(0xffedf0f2)),
      ),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          children: [
            Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: const Color(0xfffff1e4),
                    borderRadius: BorderRadius.circular(13),
                  ),
                  child: Text(
                    _two(date.day),
                    style: const TextStyle(
                      fontSize: 20,
                      fontWeight: FontWeight.w700,
                      color: Color(0xffb75000),
                    ),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        _days[date.weekday - 1],
                        style: const TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w700,
                          color: _ink,
                        ),
                      ),
                      Text(
                        '${_months[date.month - 1]} ${date.year}',
                        style: _small,
                      ),
                    ],
                  ),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 6,
                  ),
                  decoration: BoxDecoration(
                    color: late
                        ? const Color(0xffffeee8)
                        : const Color(0xffdef7ef),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: Text(
                    late ? 'Terlambat' : 'Hadir',
                    style: TextStyle(
                      fontWeight: FontWeight.w700,
                      fontSize: 12,
                      color: late
                          ? const Color(0xffa73d12)
                          : const Color(0xff00745a),
                    ),
                  ),
                ),
              ],
            ),
            const Divider(height: 26, color: Color(0xffedf0f2)),
            Row(
              children: [
                _time('Masuk', record['jam_masuk'], Icons.login_rounded, _teal),
                const SizedBox(
                  height: 32,
                  child: VerticalDivider(color: Color(0xffe0e5e9)),
                ),
                const SizedBox(width: 12),
                _time(
                  'Pulang',
                  record['jam_pulang'],
                  Icons.logout_rounded,
                  const Color(0xffdf6a10),
                ),
              ],
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                const Icon(Icons.schedule_rounded, color: _muted, size: 15),
                const SizedBox(width: 5),
                Expanded(
                  child: Text(
                    duration == null
                        ? 'Belum absen pulang'
                        : 'Durasi ${duration.inHours} jam ${duration.inMinutes % 60} menit',
                    style: _small,
                  ),
                ),
                if (early)
                  const Text(
                    'Pulang awal',
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w600,
                      color: Color(0xffac4806),
                    ),
                  ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _time(String label, String? value, IconData icon, Color color) =>
      Expanded(
        child: Row(
          children: [
            Icon(icon, color: value == null ? _muted : color, size: 20),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(label, style: _small),
                  FittedBox(
                    child: Text(
                      value == null ? '--:--' : '${_stamp(value)} WIB',
                      style: const TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.w700,
                        color: _ink,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      );
}
