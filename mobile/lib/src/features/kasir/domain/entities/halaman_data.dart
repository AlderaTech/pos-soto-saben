class HalamanData<T> {
  const HalamanData({
    required this.data,
    required this.currentPage,
    required this.perPage,
    required this.hasMore,
    this.categories = const [],
  });

  final List<T> data;
  final int currentPage;
  final int perPage;
  final bool hasMore;
  final List<MapEntry<int, String>> categories;
}
