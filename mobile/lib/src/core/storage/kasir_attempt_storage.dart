import 'dart:convert';

import 'package:shared_preferences/shared_preferences.dart';

/// Durable, cashier-scoped POS attempt storage. Pending attempts survive logout
/// and are only read after the authenticated cashier identity is verified.
class KasirAttemptStorage {
  String _key(int cashierId) => 'kasir_pos_attempt_v1_$cashierId';

  Future<Map<String, dynamic>?> read(int cashierId) async {
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getString(_key(cashierId));
    if (raw == null) return null;
    final value = jsonDecode(raw);
    if (value is! Map) return null;
    return Map<String, dynamic>.from(value);
  }

  Future<void> write(int cashierId, Map<String, dynamic> value) async {
    final prefs = await SharedPreferences.getInstance();
    final saved = await prefs.setString(_key(cashierId), jsonEncode(value));
    if (!saved) {
      throw StateError('Percobaan pembayaran belum berhasil disimpan.');
    }
  }

  Future<void> clear(int cashierId) async {
    final prefs = await SharedPreferences.getInstance();
    final removed = await prefs.remove(_key(cashierId));
    if (!removed) {
      throw StateError(
        'Status percobaan pembayaran belum berhasil diperbarui.',
      );
    }
  }
}
