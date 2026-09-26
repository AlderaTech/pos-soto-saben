import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../../../core/config/app_config.dart';
import '../../../../core/error/api_exception.dart';
import '../controllers/auth_controller.dart';
import '../widgets/login_background.dart';

class LoginPage extends StatefulWidget {
  const LoginPage({super.key});

  @override
  State<LoginPage> createState() => _LoginPageState();
}

class _LoginPageState extends State<LoginPage> {
  final email = TextEditingController();
  final password = TextEditingController();
  bool sedangMasuk = false;
  bool sandiTerlihat = false;

  Future<void> masuk() async {
    setState(() => sedangMasuk = true);
    try {
      await context.read<AuthController>().masuk(
        email.text.trim(),
        password.text,
      );
    } catch (error) {
      if (!mounted) return;
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(pesanError(error))));
    } finally {
      if (mounted) setState(() => sedangMasuk = false);
    }
  }

  @override
  void dispose() {
    email.dispose();
    password.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final lebar = MediaQuery.sizeOf(context).width;
    final authController = context.watch<AuthController>();
    final paddingLuar = lebar < 340 ? 12.0 : 24.0;
    final paddingKartu = lebar < 340 ? 16.0 : 24.0;

    return Scaffold(
      backgroundColor: const Color(0xFFF7F7F4),
      body: Stack(
        children: [
          const Positioned.fill(
            child: CustomPaint(painter: LatarMasukPainter()),
          ),
          Positioned(
            top: -34,
            right: -42,
            child: IgnorePointer(
              child: Opacity(
                opacity: 0.07,
                child: Transform.rotate(
                  angle: -0.18,
                  child: Image.asset(
                    asetLogo,
                    width: lebar < 340 ? 170 : 230,
                    height: lebar < 340 ? 170 : 230,
                    fit: BoxFit.contain,
                  ),
                ),
              ),
            ),
          ),
          Positioned(
            left: -30,
            bottom: 52,
            child: IgnorePointer(
              child: Opacity(
                opacity: 0.055,
                child: Transform.rotate(
                  angle: 0.16,
                  child: Image.asset(
                    asetLogo,
                    width: lebar < 340 ? 120 : 170,
                    height: lebar < 340 ? 120 : 170,
                    fit: BoxFit.contain,
                  ),
                ),
              ),
            ),
          ),
          SafeArea(
            child: SingleChildScrollView(
              padding: EdgeInsets.all(paddingLuar),
              child: ConstrainedBox(
                constraints: BoxConstraints(
                  minHeight:
                      MediaQuery.sizeOf(context).height -
                      MediaQuery.paddingOf(context).vertical -
                      (paddingLuar * 2),
                ),
                child: Center(
                  child: ConstrainedBox(
                    constraints: const BoxConstraints(maxWidth: 420),
                    child: Card(
                      child: Padding(
                        padding: EdgeInsets.all(paddingKartu),
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          crossAxisAlignment: CrossAxisAlignment.stretch,
                          children: [
                            Align(
                              alignment: Alignment.centerLeft,
                              child: ClipRRect(
                                borderRadius: BorderRadius.circular(12),
                                child: Image.asset(
                                  asetLogo,
                                  width: lebar < 340 ? 52 : 64,
                                  height: lebar < 340 ? 52 : 64,
                                  fit: BoxFit.cover,
                                ),
                              ),
                            ),
                            SizedBox(height: lebar < 340 ? 14 : 18),
                            Text(
                              'Masuk Kasir',
                              style: Theme.of(context).textTheme.headlineMedium,
                            ),
                            const SizedBox(height: 8),
                            const Text(
                              'Soto Saben POS',
                              style: TextStyle(
                                color: Colors.black54,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                            if (authController.galatSesi != null) ...[
                              const SizedBox(height: 12),
                              Container(
                                padding: const EdgeInsets.all(12),
                                decoration: BoxDecoration(
                                  color: const Color(0xFFFFF7ED),
                                  borderRadius: BorderRadius.circular(12),
                                  border: Border.all(
                                    color: const Color(0xFFFED7AA),
                                  ),
                                ),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      authController.galatSesi!,
                                      style: const TextStyle(fontSize: 12),
                                    ),
                                    TextButton.icon(
                                      onPressed: authController.sedangMemuat
                                          ? null
                                          : authController.muatToken,
                                      icon: const Icon(Icons.refresh, size: 18),
                                      label: const Text('Coba baca sesi lagi'),
                                    ),
                                  ],
                                ),
                              ),
                            ],
                            SizedBox(height: lebar < 340 ? 16 : 24),
                            TextField(
                              controller: email,
                              keyboardType: TextInputType.emailAddress,
                              textInputAction: TextInputAction.next,
                              decoration: const InputDecoration(
                                labelText: 'Email',
                                hintText: 'Masukkan email kasir',
                              ),
                            ),
                            const SizedBox(height: 12),
                            TextField(
                              controller: password,
                              obscureText: !sandiTerlihat,
                              onSubmitted: (_) => sedangMasuk ? null : masuk(),
                              decoration: InputDecoration(
                                labelText: 'Kata Sandi',
                                hintText: 'Masukkan kata sandi',
                                suffixIcon: IconButton(
                                  onPressed: () => setState(
                                    () => sandiTerlihat = !sandiTerlihat,
                                  ),
                                  icon: Icon(
                                    sandiTerlihat
                                        ? Icons.visibility_off
                                        : Icons.visibility,
                                    size: 20,
                                    color: const Color(0xFF71717A),
                                  ),
                                  tooltip: sandiTerlihat
                                      ? 'Sembunyikan kata sandi'
                                      : 'Tampilkan kata sandi',
                                ),
                              ),
                            ),
                            const SizedBox(height: 16),
                            AnimatedSwitcher(
                              duration: const Duration(milliseconds: 180),
                              child: FilledButton(
                                key: ValueKey(sedangMasuk),
                                onPressed: sedangMasuk ? null : masuk,
                                child: Text(
                                  sedangMasuk ? 'Memproses...' : 'Masuk',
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
          ),
        ],
      ),
    );
  }
}
