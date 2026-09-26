class MenuKasir {
  const MenuKasir({
    required this.id,
    required this.nama,
    required this.hargaJual,
    required this.stokMenu,
    this.kategori,
    this.kategoriId,
    this.gambarUrl,
  });

  final int id;
  final String nama;
  final int hargaJual;
  final int stokMenu;
  final String? kategori;
  final int? kategoriId;
  final String? gambarUrl;
}
