import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mobile/src/features/kasir/domain/entities/menu_kasir.dart';
import 'package:mobile/src/features/kasir/domain/entities/rincian_kirim.dart';
import 'package:mobile/src/features/kasir/domain/entities/transaksi_kasir.dart';
import 'package:mobile/src/features/kasir/domain/repositories/kasir_repository.dart';
import 'package:mobile/src/features/kasir/presentation/controllers/kasir_controller.dart';
import 'package:mobile/src/features/kasir/presentation/pages/kasir_page.dart';
import 'package:provider/provider.dart';

void main() {
  testWidgets('membuka keranjang lalu dialog pembayaran', (tester) async {
    const menu = MenuKasir(
      id: 1,
      nama: 'Soto Ayam',
      hargaJual: 15000,
      stokMenu: 10,
    );
    final controller =
        KasirController(repository: _FakeKasirRepository(), token: 'token-test')
          ..daftarMenu = const [menu]
          ..sedangMemuat = false
          ..sedangMemuatMenu = false
          ..sedangMemuatTransaksi = false;
    addTearDown(controller.dispose);
    controller.ubahJumlah(menu, 1);

    await tester.pumpWidget(
      ChangeNotifierProvider<KasirController>.value(
        value: controller,
        child: const MaterialApp(home: KasirPage()),
      ),
    );

    await tester.tap(find.byIcon(Icons.shopping_cart_checkout));
    await tester.pumpAndSettle();

    expect(find.text('Keranjang'), findsOneWidget);
    expect(find.text('Soto Ayam'), findsWidgets);

    await tester.tap(find.text('Lanjut Pembayaran'));
    await tester.pumpAndSettle();

    expect(find.text('Pembayaran'), findsOneWidget);
    expect(find.text('Uang Diterima'), findsOneWidget);
  });

  testWidgets('mempertahankan fokus pencarian saat data dimuat ulang', (
    tester,
  ) async {
    const menu = MenuKasir(
      id: 1,
      nama: 'Soto Ayam',
      hargaJual: 15000,
      stokMenu: 10,
    );
    final repository = _RefreshKasirRepository(menu: menu);
    final controller =
        KasirController(repository: repository, token: 'token-test')
          ..daftarMenu = const [menu]
          ..sedangMemuat = false
          ..sedangMemuatMenu = false
          ..sedangMemuatTransaksi = false;
    addTearDown(controller.dispose);

    await tester.pumpWidget(
      ChangeNotifierProvider<KasirController>.value(
        value: controller,
        child: const MaterialApp(home: KasirPage()),
      ),
    );

    await tester.tap(find.widgetWithText(TextField, 'Cari menu'));
    await tester.enterText(find.widgetWithText(TextField, 'Cari menu'), 'soto');
    await tester.pump();

    expect(tester.testTextInput.isVisible, isTrue);

    final refresh = controller.muatData();
    await tester.pump();

    expect(find.text('Soto Ayam'), findsWidgets);
    expect(find.byType(CircularProgressIndicator), findsNothing);
    expect(find.byType(LinearProgressIndicator), findsOneWidget);
    expect(tester.testTextInput.isVisible, isTrue);

    repository.completeRefresh();
    await refresh;
    await tester.pump();

    expect(find.text('Soto Ayam'), findsWidgets);
    expect(tester.testTextInput.isVisible, isTrue);
  });
}

class _FakeKasirRepository implements KasirRepository {
  @override
  Future<List<MenuKasir>> ambilMenu(String token) async => const [];

  @override
  Future<List<TransaksiKasir>> ambilTransaksi(String token) async => const [];

  @override
  Future<TransaksiKasir> ambilDetailTransaksi(String token, int id) async =>
      _transaksi;

  @override
  Future<TransaksiKasir> simpanTransaksi({
    required String token,
    required List<RincianKirim> rincian,
    required int uangDiterima,
    required String metodePembayaran,
    String? idempotencyKey,
  }) async => _transaksi;

  static final _transaksi = TransaksiKasir(
    id: 1,
    kodeTransaksi: 'TRX-TEST-0001',
    subtotal: 15000,
    diskon: 0,
    totalBayar: 15000,
    uangDiterima: 15000,
    uangKembali: 0,
    metodePembayaran: 'tunai',
    status: 'selesai',
    tanggalTransaksi: DateTime(2026, 5, 31, 12),
  );
}

class _RefreshKasirRepository implements KasirRepository {
  _RefreshKasirRepository({required this.menu});

  final MenuKasir menu;
  final _menuCompleter = Completer<List<MenuKasir>>();
  final _transactionCompleter = Completer<List<TransaksiKasir>>();

  void completeRefresh() {
    if (!_menuCompleter.isCompleted) {
      _menuCompleter.complete([menu]);
    }
    if (!_transactionCompleter.isCompleted) {
      _transactionCompleter.complete(const []);
    }
  }

  @override
  Future<List<MenuKasir>> ambilMenu(String token) => _menuCompleter.future;

  @override
  Future<List<TransaksiKasir>> ambilTransaksi(String token) =>
      _transactionCompleter.future;

  @override
  Future<TransaksiKasir> ambilDetailTransaksi(String token, int id) async =>
      _FakeKasirRepository._transaksi;

  @override
  Future<TransaksiKasir> simpanTransaksi({
    required String token,
    required List<RincianKirim> rincian,
    required int uangDiterima,
    required String metodePembayaran,
    String? idempotencyKey,
  }) async => _FakeKasirRepository._transaksi;
}
