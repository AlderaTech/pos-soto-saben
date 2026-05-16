import 'package:flutter/material.dart';

class LatarMasukPainter extends CustomPainter {
  const LatarMasukPainter();

  @override
  void paint(Canvas canvas, Size size) {
    final latar = Paint()
      ..shader = const LinearGradient(
        begin: Alignment.topLeft,
        end: Alignment.bottomRight,
        colors: [Color(0xFFF4FBF7), Color(0xFFFFF8EA), Color(0xFFF7F7F4)],
      ).createShader(Offset.zero & size);
    final pitaAtas = Paint()
      ..shader = const LinearGradient(
        begin: Alignment.topLeft,
        end: Alignment.bottomRight,
        colors: [Color(0xFFD7F2E6), Color(0xFFEAF8F1)],
      ).createShader(Offset.zero & size)
      ..style = PaintingStyle.fill;
    final pitaBawah = Paint()
      ..shader = const LinearGradient(
        begin: Alignment.bottomLeft,
        end: Alignment.topRight,
        colors: [Color(0xFFFFEDBF), Color(0xFFFFFAEA)],
      ).createShader(Offset.zero & size)
      ..style = PaintingStyle.fill;
    final garis = Paint()
      ..color = const Color(0x14047857)
      ..strokeWidth = 1;
    final garisTebal = Paint()
      ..color = const Color(0x10D97706)
      ..strokeWidth = 18
      ..strokeCap = StrokeCap.round;

    canvas.drawRect(Offset.zero & size, latar);

    final jalurAtas = Path()
      ..moveTo(0, 0)
      ..lineTo(size.width, 0)
      ..lineTo(size.width, size.height * 0.24)
      ..quadraticBezierTo(
        size.width * 0.58,
        size.height * 0.38,
        0,
        size.height * 0.26,
      )
      ..close();
    canvas.drawPath(jalurAtas, pitaAtas);

    final jalurBawah = Path()
      ..moveTo(size.width, size.height)
      ..lineTo(0, size.height)
      ..lineTo(0, size.height * 0.76)
      ..quadraticBezierTo(
        size.width * 0.46,
        size.height * 0.64,
        size.width,
        size.height * 0.72,
      )
      ..close();
    canvas.drawPath(jalurBawah, pitaBawah);

    canvas.drawLine(
      Offset(-40, size.height * 0.34),
      Offset(size.width * 0.72, -24),
      garisTebal,
    );
    canvas.drawLine(
      Offset(size.width * 0.18, size.height + 30),
      Offset(size.width + 40, size.height * 0.58),
      garisTebal,
    );

    for (var x = -size.height; x < size.width; x += 34) {
      canvas.drawLine(
        Offset(x.toDouble(), size.height),
        Offset(x + size.height, 0),
        garis,
      );
    }
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}
