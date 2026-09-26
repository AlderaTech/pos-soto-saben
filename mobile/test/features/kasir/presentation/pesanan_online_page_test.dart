import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:dio/dio.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:mobile/src/core/network/api_client.dart';
import 'package:mobile/src/features/kasir/data/repositories/pesanan_online_repository_impl.dart';
import 'package:mobile/src/features/kasir/domain/entities/menu_kasir.dart';
import 'package:mobile/src/features/kasir/domain/entities/pesanan_online.dart';
import 'package:mobile/src/features/kasir/domain/entities/rincian_kirim.dart';
import 'package:mobile/src/features/kasir/domain/entities/transaksi_kasir.dart';
import 'package:mobile/src/features/kasir/domain/repositories/kasir_repository.dart';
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
    final bucket = PageStorageBucket();
    final requests = <RequestOptions>[];
    final onlineOrders = PesananOnlineController(
      repository: PesananOnlineRepositoryImpl(
        ApiClient(dio: _fakeApi(requests)),
      ),
      token: 'token-test',
    );
    addTearDown(cashier.dispose);
    addTearDown(onlineOrders.dispose);

    Widget buildApp() => MultiProvider(
      providers: [
        ChangeNotifierProvider<KasirController>.value(value: cashier),
        ChangeNotifierProvider<PesananOnlineController>.value(
          value: onlineOrders,
        ),
      ],
      child: MaterialApp(
        home: PageStorage(bucket: bucket, child: const KasirPage()),
      ),
    );

    await tester.pumpWidget(buildApp());

    await tester.tap(find.text('Pesanan Online'));
    await tester.pumpAndSettle();

    expect(find.text('ORD-20260927-001'), findsOneWidget);
    expect(find.text('Pelanggan Baru'), findsOneWidget);
    expect(tester.takeException(), isNull);
    expect(requests, hasLength(2));
    expect(
      requests.map((request) => request.queryParameters['status']),
      containsAll(['menunggu_verifikasi', 'diterima']),
    );
    expect(
      requests.every(
        (request) => request.headers['Authorization'] == 'Bearer token-test',
      ),
      isTrue,
    );

    await tester.tap(find.text('ORD-20260927-001'));
    await tester.pumpAndSettle();
    expect(find.textContaining('Tahu Goreng'), findsOneWidget);
    expect(find.text('Verifikasi & terima'), findsOneWidget);
    expect(tester.takeException(), isNull);

    final listContext = tester.element(
      find.byKey(
        const PageStorageKey<StatusPesananOnline>(
          StatusPesananOnline.menungguVerifikasi,
        ),
      ),
    );
    bucket.writeState(listContext, 180.0);

    await tester.pumpWidget(const SizedBox.shrink());
    await tester.pumpWidget(buildApp());
    await tester.pumpAndSettle();
    await tester.tap(find.text('Pesanan Online'));
    await tester.pumpAndSettle();
    expect(find.text('ORD-20260927-001'), findsOneWidget);
    expect(tester.takeException(), isNull);

    await tester.tap(find.text('Siap dibayar'));
    await tester.pumpAndSettle();
    expect(find.text('ORD-20260927-002'), findsOneWidget);
    await tester.tap(find.text('ORD-20260927-002'));
    await tester.pumpAndSettle();

    final payButton = tester.getRect(find.text('Catat pembayaran'));
    final cancelOrderButton = tester.getRect(find.text('Batalkan'));
    expect(payButton.center.dy, closeTo(cancelOrderButton.center.dy, 1.0));
    expect(payButton.right, lessThan(cancelOrderButton.left));
    expect(tester.takeException(), isNull);
  });
}

const _apiOrder = {
  'id': 91,
  'kode': 'ORD-20260927-001',
  'nama': 'Pelanggan Baru',
  'nomor_telepon': '081234567890',
  'jadwal_ambil': '2026-09-27T12:00:00+07:00',
  'status': 'menunggu_verifikasi',
  'subtotal': '24000.00',
  'total_bayar': '24000.00',
  'rincian': [
    {
      'nama_menu': 'Tahu Goreng',
      'harga_jual': '12000.00',
      'jumlah': 2,
      'subtotal': '24000.00',
    },
  ],
  'pembayaran_aktif': null,
};

final _apiAcceptedOrder = Map<String, Object?>.of(_apiOrder)
  ..addAll({'id': 92, 'kode': 'ORD-20260927-002', 'status': 'diterima'});

Dio _fakeApi(List<RequestOptions> requests) {
  final dio = Dio(BaseOptions(baseUrl: 'https://api.test/api'));
  dio.interceptors.add(
    InterceptorsWrapper(
      onRequest: (request, handler) {
        requests.add(request);
        final status = request.queryParameters['status'];
        handler.resolve(
          Response<dynamic>(
            requestOptions: request,
            statusCode: 200,
            data: {
              'data': status == 'menunggu_verifikasi'
                  ? [_apiOrder]
                  : [_apiAcceptedOrder],
              'meta': {'current_page': 1, 'per_page': 25, 'has_more': false},
            },
          ),
        );
      },
    ),
  );
  return dio;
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
