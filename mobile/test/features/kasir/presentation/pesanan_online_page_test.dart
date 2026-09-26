import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:mobile/src/features/kasir/domain/entities/menu_kasir.dart';
import 'package:mobile/src/features/kasir/domain/entities/pesanan_online.dart';
import 'package:mobile/src/features/kasir/domain/entities/rincian_kirim.dart';
import 'package:mobile/src/features/kasir/domain/entities/transaksi_kasir.dart';
import 'package:mobile/src/features/kasir/domain/repositories/kasir_repository.dart';
import 'package:mobile/src/features/kasir/domain/repositories/pesanan_online_repository.dart';
import 'package:mobile/src/features/kasir/presentation/controllers/kasir_controller.dart';
import 'package:mobile/src/features/kasir/presentation/controllers/pesanan_online_controller.dart';
import 'package:mobile/src/features/kasir/presentation/pages/kasir_page.dart';
import 'package:provider/provider.dart';

void main() {
  setUpAll(() async {
    await initializeDateFormatting('id_ID');
  });

  testWidgets('menampilkan pesanan baru pada tab Pesanan Online', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(360, 800);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    final cashier =
        KasirController(repository: _FakeKasirRepository(), token: 'token-test')
          ..sedangMemuat = false
          ..sedangMemuatMenu = false
          ..sedangMemuatTransaksi = false;
    final onlineOrders = PesananOnlineController(
      repository: _IncomingOrderRepository(),
      token: 'token-test',
    );
    addTearDown(cashier.dispose);
    addTearDown(onlineOrders.dispose);

    await tester.pumpWidget(
      MultiProvider(
        providers: [
          ChangeNotifierProvider<KasirController>.value(value: cashier),
          ChangeNotifierProvider<PesananOnlineController>.value(
            value: onlineOrders,
          ),
        ],
        child: const MaterialApp(home: KasirPage()),
      ),
    );

    await tester.tap(find.text('Pesanan Online'));
    await tester.pumpAndSettle();

    expect(find.text('ORD-20260927-001'), findsOneWidget);
    expect(find.text('Pelanggan Baru'), findsOneWidget);
    expect(tester.takeException(), isNull);

    await tester.tap(find.text('ORD-20260927-001'));
    await tester.pumpAndSettle();
    expect(find.textContaining('Tahu Goreng'), findsOneWidget);
    expect(find.text('Verifikasi & terima'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });
}

class _IncomingOrderRepository implements PesananOnlineRepository {
  static const _order = PesananOnline(
    id: 91,
    kode: 'ORD-20260927-001',
    nama: 'Pelanggan Baru',
    nomorTelepon: '081234567890',
    jadwalAmbil: '2026-09-27T12:00:00+07:00',
    status: 'menunggu_verifikasi',
    subtotal: 24000,
    totalBayar: 24000,
    rincian: [
      RincianPesananOnline(
        namaMenu: 'Tahu Goreng',
        hargaJual: 12000,
        jumlah: 2,
        subtotal: 24000,
      ),
    ],
  );

  @override
  Future<HalamanPesananOnline> ambilPesanan({
    required String token,
    required StatusPesananOnline status,
    int page = 1,
    int perPage = 25,
  }) async => HalamanPesananOnline(
    data: status == StatusPesananOnline.menungguVerifikasi
        ? const [_order]
        : const [],
    currentPage: 1,
    hasMore: false,
  );

  @override
  Future<void> terima({required String token, required int id}) async {}

  @override
  Future<void> tolak({
    required String token,
    required int id,
    String? alasan,
  }) async {}

  @override
  Future<void> batalkan({
    required String token,
    required int id,
    String? alasan,
  }) async {}

  @override
  Future<TransaksiKasir> bayar({
    required String token,
    required int id,
    required String metodePembayaran,
    required int uangDiterima,
  }) async => throw UnimplementedError();
}

class _FakeKasirRepository implements KasirRepository {
  @override
  Future<List<MenuKasir>> ambilMenu(String token) async => const [];

  @override
  Future<List<TransaksiKasir>> ambilTransaksi(String token) async => const [];

  @override
  Future<TransaksiKasir> ambilDetailTransaksi(String token, int id) async =>
      throw UnimplementedError();

  @override
  Future<TransaksiKasir> simpanTransaksi({
    required String token,
    required List<RincianKirim> rincian,
    required int uangDiterima,
    required String metodePembayaran,
    String? idempotencyKey,
  }) async => throw UnimplementedError();
}
