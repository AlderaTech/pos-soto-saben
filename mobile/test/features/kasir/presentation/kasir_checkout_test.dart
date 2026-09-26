import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mobile/src/features/kasir/domain/entities/menu_kasir.dart';
import 'package:mobile/src/features/kasir/domain/entities/pembayaran_duitku.dart';
import 'package:mobile/src/features/kasir/domain/entities/rincian_kirim.dart';
import 'package:mobile/src/features/kasir/domain/entities/transaksi_kasir.dart';
import 'package:mobile/src/features/kasir/domain/repositories/kasir_repository.dart';
import 'package:mobile/src/core/widgets/responsive_alert_dialog.dart';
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
    final paymentDialog = find.byType(ResponsiveAlertDialog);
    final paymentSurface = find.descendant(
      of: paymentDialog,
      matching: find.byWidgetPredicate(
        (widget) => widget is Material && widget.type == MaterialType.card,
      ),
    );
    expect(tester.getSize(paymentSurface).width, 560);
  });

  testWidgets('dialog pembayaran melebar dan tombol tetap berdampingan', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(360, 800);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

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
    await tester.tap(find.text('Lanjut Pembayaran'));
    await tester.pumpAndSettle();

    final dialog = find.byType(ResponsiveAlertDialog);
    expect(dialog, findsOneWidget);
    final dialogSurface = find.descendant(
      of: dialog,
      matching: find.byWidgetPredicate(
        (widget) => widget is Material && widget.type == MaterialType.card,
      ),
    );
    expect(dialogSurface, findsOneWidget);
    expect(tester.getSize(dialogSurface).width, 328);

    final cancel = tester.getRect(find.widgetWithText(OutlinedButton, 'Batal'));
    final save = tester.getRect(find.widgetWithText(FilledButton, 'Simpan'));
    expect((cancel.center.dy - save.center.dy).abs(), lessThan(1));
    expect(tester.takeException(), isNull);
  });

  testWidgets('checkout mengganti isi dialog pembayaran yang sama', (
    tester,
  ) async {
    const menu = MenuKasir(
      id: 1,
      nama: 'Soto Ayam',
      hargaJual: 15000,
      stokMenu: 10,
    );
    final controller =
        KasirController(
            repository: _FakeDuitkuKasirRepository(),
            token: 'token-test',
          )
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
    await tester.tap(find.text('Lanjut Pembayaran'));
    await tester.pumpAndSettle();

    await tester.tap(find.text('Digital'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Lanjut ke Duitku'));
    await tester.pump();

    expect(find.text('Checkout Duitku'), findsOneWidget);
    expect(find.text('Pembayaran'), findsNothing);
    expect(find.byType(ResponsiveAlertDialog), findsOneWidget);
    expect(find.byType(Dialog), findsOneWidget);
    expect(tester.takeException(), isNull);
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
    controller.dispose();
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

class _FakeDuitkuKasirRepository extends _FakeKasirRepository
    implements KasirRepositoryDenganDuitku {
  @override
  Future<PembayaranDuitku> mulaiPembayaranDigital({
    required String token,
    required List<RincianKirim> rincian,
    required String idempotencyKey,
  }) async => PembayaranDuitku(
    id: 21,
    status: 'pending',
    merchantOrderId: 'TRX-TEST-POP',
    amount: 15000,
    expiresAt: DateTime.now().add(const Duration(minutes: 30)),
    metode: 'pop',
    paymentUrl: 'https://checkout.example.test/payment',
  );

  @override
  Future<PembayaranDuitku> periksaPembayaranDuitku({
    required String token,
    required PembayaranDuitku pembayaran,
  }) async => pembayaran;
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
