import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mobile/src/core/widgets/responsive_alert_dialog.dart';

void main() {
  testWidgets('menyusun dua aksi dialog sejajar pada layar ponsel', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(360, 800);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    await tester.pumpWidget(
      MaterialApp(
        home: Builder(
          builder: (context) => Scaffold(
            body: Center(
              child: FilledButton(
                onPressed: () => showDialog<void>(
                  context: context,
                  builder: (context) => ResponsiveAlertDialog(
                    title: const Text('Keluar dari aplikasi?'),
                    actions: [
                      TextButton(
                        onPressed: () => Navigator.pop(context),
                        child: const Text('Batal'),
                      ),
                      FilledButton(
                        onPressed: () => Navigator.pop(context),
                        child: const Text('Keluar'),
                      ),
                    ],
                  ),
                ),
                child: const Text('Buka dialog'),
              ),
            ),
          ),
        ),
      ),
    );

    await tester.tap(find.text('Buka dialog'));
    await tester.pumpAndSettle();

    final cancelButton = tester.getRect(
      find.ancestor(of: find.text('Batal'), matching: find.byType(TextButton)),
    );
    final exitButton = tester.getRect(
      find.ancestor(
        of: find.text('Keluar'),
        matching: find.byType(FilledButton),
      ),
    );
    expect(cancelButton.top, closeTo(exitButton.top, 0.1));
    expect(cancelButton.bottom, closeTo(exitButton.bottom, 0.1));
    expect(cancelButton.right, lessThan(exitButton.left));
    expect(tester.takeException(), isNull);
  });
}
