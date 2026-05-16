import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'package:mobile/main.dart';

void main() {
  testWidgets('menampilkan halaman masuk kasir', (WidgetTester tester) async {
    SharedPreferences.setMockInitialValues({});
    await tester.pumpWidget(const AplikasiPos());
    await tester.pumpAndSettle();

    expect(find.text('Masuk Kasir'), findsOneWidget);
    expect(find.text('Soto Saben POS'), findsOneWidget);
  });
}
