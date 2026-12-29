import 'package:flutter/material.dart';
import 'package:get/get.dart';

import '../controllers/home_controller.dart';
import 'dashboard.dart';

class HomeView extends GetView<HomeController> {
  const HomeView({super.key});

  static const _ink = Color(0xff20232b);
  static const _muted = Color(0xff606b78);
  static const _teal = Color(0xff007e83);

  @override
  Widget build(BuildContext context) => Obx(() {
    if (controller.loggedIn.value) return const Dashboard();
    final busy = controller.busy.value;
    final hidden = controller.hidden.value;
    final error = controller.error.value;
    return Scaffold(
      body: Container(
        width: double.infinity,
        decoration: const BoxDecoration(
          gradient: LinearGradient(
            begin: Alignment.topRight,
            end: Alignment.bottomLeft,
            colors: [
              Color(0xffffd5b5),
              Color(0xfffff7f1),
              Color(0xffedf6f6),
              Color(0xffffe9d9),
            ],
            stops: [0, .32, .72, 1],
          ),
        ),
        child: SafeArea(
          child: Center(
            child: SingleChildScrollView(
              keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
              padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 28),
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 430),
                child: Column(
                  children: [
                    const _Brand(),
                    const SizedBox(height: 30),
                    Container(
                      padding: const EdgeInsets.fromLTRB(22, 28, 22, 24),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(26),
                        boxShadow: const [
                          BoxShadow(
                            color: Color(0x0c344454),
                            offset: Offset(0, 10),
                            blurRadius: 28,
                          ),
                        ],
                      ),
                      child: AutofillGroup(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.stretch,
                          children: [
                            const Text(
                              'Selamat datang',
                                textAlign: TextAlign.center,
                              style: TextStyle(
                                fontSize: 25,
                                fontWeight: FontWeight.w700,
                                letterSpacing: -.6,
                                color: _ink,
                              ),
                            ),
                            const SizedBox(height: 6),
                            const Text(
                                textAlign: TextAlign.center,
                              'Masuk dengan akun pegawai Anda.',
                              style: TextStyle(color: _muted),
                            ),
                            const SizedBox(height: 26),
                            _field(
                              label: 'Email',
                              hint: 'nama@instansi.go.id',
                              icon: Icons.mail_outline_rounded,
                              input: controller.email,
                              busy: busy,
                            ),
                            const SizedBox(height: 18),
                            _field(
                              label: 'Kata sandi',
                              hint: 'Masukkan kata sandi',
                              icon: Icons.lock_outline_rounded,
                              input: controller.password,
                              busy: busy,
                              hidden: hidden,
                            ),
                            if (error.isNotEmpty)
                              Padding(
                                padding: const EdgeInsets.only(top: 14),
                                child: Semantics(
                                  liveRegion: true,
                                  child: Text(
                                    error,
                                    style: const TextStyle(
                                      color: Color(0xffae3326),
                                    ),
                                  ),
                                ),
                              ),
                            const SizedBox(height: 24),
                            FilledButton(
                              onPressed: busy ? null : controller.login,
                              style: FilledButton.styleFrom(
                                minimumSize: const Size(0, 52),
                                backgroundColor: const Color(0xffdf5900),
                                disabledBackgroundColor: const Color(
                                  0xffb94b00,
                                ),
                                foregroundColor: Colors.white,
                              ),
                              child: busy
                                  ? const SizedBox.square(
                                      dimension: 22,
                                      child: CircularProgressIndicator(
                                        strokeWidth: 2.5,
                                        color: Colors.white,
                                        semanticsLabel: 'Sedang masuk',
                                      ),
                                    )
                                  : const Row(
                                      mainAxisSize: MainAxisSize.min,
                                      children: [
                                        Text(
                                          'Masuk',
                                          style: TextStyle(
                                            fontSize: 17,
                                            fontWeight: FontWeight.w700,
                                          ),
                                        ),
                                        SizedBox(width: 10),
                                        Icon(
                                          Icons.arrow_forward_rounded,
                                          size: 20,
                                        ),
                                      ],
                                    ),
                            ),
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
    );
  });

  Widget _field({
    required String label,
    required String hint,
    required IconData icon,
    required TextEditingController input,
    required bool busy,
    bool? hidden,
  }) {
    final password = hidden != null;
    final border = OutlineInputBorder(
      borderRadius: BorderRadius.circular(14),
      borderSide: const BorderSide(color: Color(0xffe2e7eb)),
    );
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: const TextStyle(fontWeight: FontWeight.w600, color: _ink),
        ),
        const SizedBox(height: 8),
        Semantics(
          label: label,
          child: TextField(
            controller: input,
            enabled: !busy,
            cursorColor: _teal,
            obscureText: hidden ?? false,
            autocorrect: false,
            enableSuggestions: false,
            autofillHints: [
              password ? AutofillHints.password : AutofillHints.username,
            ],
            keyboardType: password
                ? TextInputType.visiblePassword
                : TextInputType.emailAddress,
            textInputAction: password
                ? TextInputAction.done
                : TextInputAction.next,
            onSubmitted: password ? (_) => controller.login() : null,
            decoration: InputDecoration(
              hintText: hint,
              hintStyle: const TextStyle(fontSize: 14, color: _muted),
              filled: true,
              fillColor: const Color(0xfff8fafb),
              enabledBorder: border,
              disabledBorder: border,
              focusedBorder: border.copyWith(
                borderSide: const BorderSide(color: _teal, width: 1.5),
              ),
              prefixIcon: Icon(icon, color: _muted, size: 21),
              suffixIcon: hidden == null
                  ? null
                  : IconButton(
                      tooltip: hidden ? 'Tampilkan' : 'Sembunyikan',
                      onPressed: busy ? null : controller.hidden.toggle,
                      icon: Icon(
                        hidden
                            ? Icons.visibility_outlined
                            : Icons.visibility_off_outlined,
                        color: _muted,
                        size: 21,
                      ),
                    ),
            ),
          ),
        ),
      ],
    );
  }
}

class _Brand extends StatelessWidget {
  const _Brand();

  @override
  Widget build(BuildContext context) => Column(
    children: [
      Stack(
        clipBehavior: Clip.none,
        children: [
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              borderRadius: BorderRadius.circular(23),
              gradient: const LinearGradient(
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
                colors: [Color(0xffffa13c), Color(0xffed6000)],
              ),
              boxShadow: const [
                BoxShadow(
                  color: Color(0x30e87212),
                  blurRadius: 20,
                  offset: Offset(0, 8),
                ),
              ],
            ),
            child: const Icon(
              Icons.calendar_month_rounded,
              size: 42,
              color: Colors.white,
            ),
          ),
          const Positioned(
            right: -6,
            bottom: -5,
            child: CircleAvatar(
              radius: 16,
              backgroundColor: Colors.white,
              child: CircleAvatar(
                radius: 13,
                backgroundColor: HomeView._teal,
                child: Icon(Icons.check_rounded, size: 19, color: Colors.white),
              ),
            ),
          ),
        ],
      ),
      const SizedBox(height: 16),
      const Text(
        'E-Presensi',
        style: TextStyle(
          fontSize: 28,
          fontWeight: FontWeight.w800,
          color: HomeView._ink,
          letterSpacing: -.9,
        ),
      ),
    ],
  );
}
