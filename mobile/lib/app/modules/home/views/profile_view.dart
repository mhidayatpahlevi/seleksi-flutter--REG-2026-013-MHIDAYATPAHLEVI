import 'package:flutter/material.dart';
import 'package:get/get.dart';

import '../../../data/presensi_api.dart';
import '../controllers/home_controller.dart';

class ProfileView extends GetView<HomeController> {
  const ProfileView({super.key});
  static const ink = Color(0xff20232b);
  static const muted = Color(0xff69717c);

  @override
  Widget build(BuildContext context) => Obx(() {
    final user = controller.profile.value;
    final busy = controller.busy.value;
    final error = controller.error.value;
    return DecoratedBox(
      decoration: const BoxDecoration(
        gradient: LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [Color(0xfffaf8f6), Color(0xffeef5f5), Color(0xfff8f8fa)],
        ),
      ),
      child: DecoratedBox(
        decoration: const BoxDecoration(
          gradient: RadialGradient(
            center: Alignment(1, -1),
            radius: .96,
            colors: [Color(0xffffd8be), Color(0x00ffe3d0)],
          ),
        ),
        child: DecoratedBox(
          decoration: const BoxDecoration(
            gradient: RadialGradient(
              center: Alignment(-1, .88),
              radius: .76,
              colors: [Color(0x90ffe2d1), Color(0x00ffe2d1)],
            ),
          ),
          child: SafeArea(
            bottom: false,
            child: RefreshIndicator(
              onRefresh: controller.reload,
              child: ListView(
                physics: const AlwaysScrollableScrollPhysics(),
                padding: const EdgeInsets.fromLTRB(18, 14, 18, 24),
                children: [
                  Align(
                    alignment: Alignment.centerLeft,
                    child: IconButton.filled(
                      tooltip: 'Kembali',
                      style: IconButton.styleFrom(
                        backgroundColor: Colors.white,
                        foregroundColor: ink,
                      ),
                      onPressed: () =>
                          controller.section.value = HomeSection.home,
                      icon: const Icon(Icons.arrow_back_rounded, size: 22),
                    ),
                  ),
                  const SizedBox(height: 12),
                  const Text(
                    'Profil pegawai',
                    style: TextStyle(
                      fontSize: 26,
                      fontWeight: FontWeight.w700,
                      color: ink,
                      letterSpacing: -.6,
                    ),
                  ),
                  const SizedBox(height: 18),
                  if (busy) const LinearProgressIndicator(),
                  if (error.isNotEmpty)
                    Padding(
                      padding: const EdgeInsets.only(bottom: 12),
                      child: Text(
                        error,
                        style: const TextStyle(color: Colors.red),
                      ),
                    ),
                  if (user != null) _identity(context, user),
                  const SizedBox(height: 22),
                  _entry(
                    Icons.calendar_month_outlined,
                    'Riwayat absen',
                    () => controller.section.value = HomeSection.history,
                  ),
                  _entry(
                    Icons.access_time_rounded,
                    'Jam kerja',
                    () => controller.section.value = HomeSection.detail,
                  ),
                  const SizedBox(height: 16),
                  _entry(
                    Icons.sync_rounded,
                    'Perbarui data',
                    busy ? null : controller.reload,
                  ),
                  _entry(
                    Icons.logout_rounded,
                    'Keluar',
                    busy ? null : controller.logout,
                    color: const Color(0xffb4382c),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  });

  Widget _identity(BuildContext context, Json user) {
    final name = user['nama'] as String;
    final initials = name
        .trim()
        .split(RegExp(r'\s+'))
        .where((word) => word.isNotEmpty)
        .take(2)
        .map((word) => word.characters.first)
        .join()
        .toUpperCase();
    final photo = Uri.tryParse(user['foto']?.toString() ?? '');
    return Material(
      color: Colors.white,
      borderRadius: BorderRadius.circular(24),
      child: Padding(
        padding: const EdgeInsets.fromLTRB(16, 22, 16, 22),
        child: Column(
          children: [
            CircleAvatar(
              radius: 44,
              backgroundColor: const Color(0xfffff1e7),
              child: CircleAvatar(
                radius: 40,
                backgroundColor: const Color(0xffffdfc5),
                foregroundImage:
                    photo != null &&
                        photo.scheme == 'https' &&
                        photo.host.isNotEmpty
                    ? NetworkImage(photo.toString())
                    : null,
                child: Text(
                  initials,
                  style: const TextStyle(
                    color: Color(0xff9e4305),
                    fontWeight: FontWeight.w700,
                    fontSize: 28,
                  ),
                ),
              ),
            ),
            const SizedBox(height: 12),
            Text(
              name,
              textAlign: TextAlign.center,
              style: const TextStyle(
                fontSize: 20,
                fontWeight: FontWeight.w700,
                color: ink,
              ),
            ),
            const SizedBox(height: 4),
            Text(
              user['email'],
              textAlign: TextAlign.center,
              style: const TextStyle(color: muted),
            ),
            const SizedBox(height: 10),
            Wrap(
              alignment: WrapAlignment.center,
              crossAxisAlignment: WrapCrossAlignment.center,
              spacing: 8,
              runSpacing: 4,
              children: [
                Text(
                  user['jabatan'],
                  textAlign: TextAlign.center,
                  style: const TextStyle(color: muted, fontSize: 13),
                ),
                const Icon(
                  Icons.business_rounded,
                  size: 16,
                  color: Color(0xffe47925),
                ),
                Text(
                  user['nama_unit'],
                  textAlign: TextAlign.center,
                  style: const TextStyle(color: muted, fontSize: 13),
                ),
              ],
            ),
            const SizedBox(height: 18),
            FilledButton.icon(
              style: FilledButton.styleFrom(
                backgroundColor: const Color(0xffec6809),
                foregroundColor: Colors.white,
                minimumSize: const Size(156, 48),
              ),
              icon: const Icon(Icons.badge_outlined, size: 20),
              label: const Text(
                'Kartu pegawai',
                style: TextStyle(fontWeight: FontWeight.w600),
              ),
              onPressed: () => _showCard(context, user),
            ),
          ],
        ),
      ),
    );
  }

  Widget _entry(
    IconData icon,
    String label,
    VoidCallback? action, {
    Color color = ink,
  }) => Padding(
    padding: const EdgeInsets.only(bottom: 3),
    child: Material(
      color: Colors.white,
      borderRadius: BorderRadius.circular(14),
      clipBehavior: Clip.antiAlias,
      child: ListTile(
        enabled: action != null,
        onTap: action,
        leading: Icon(icon, color: color, size: 23),
        title: Text(
          label,
          style: TextStyle(
            color: color,
            fontSize: 15,
            fontWeight: FontWeight.w600,
          ),
        ),
        trailing: const Icon(
          Icons.chevron_right_rounded,
          color: Color(0xff9ea5ab),
        ),
      ),
    ),
  );

  void _showCard(BuildContext context, Json user) {
    showModalBottomSheet<void>(
      context: context,
      showDragHandle: true,
      isScrollControlled: true,
      useSafeArea: true,
      backgroundColor: Colors.white,
      builder: (context) => SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.fromLTRB(22, 0, 22, 24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              const Text(
                'Kartu pegawai',
                style: TextStyle(fontSize: 22, fontWeight: FontWeight.bold),
              ),
              const SizedBox(height: 16),
              for (final field in [
                ('NIP', 'nip'),
                ('Nama', 'nama'),
                ('Jabatan', 'jabatan'),
                ('Unit kerja', 'nama_unit'),
                ('Email', 'email'),
              ])
                ListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text(
                    field.$1,
                    style: const TextStyle(fontSize: 13, color: muted),
                  ),
                  subtitle: SelectableText(
                    user[field.$2],
                    style: const TextStyle(
                      fontSize: 16,
                      color: ink,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
              TextButton(
                onPressed: () => Navigator.pop(context),
                child: const Text('Tutup'),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
