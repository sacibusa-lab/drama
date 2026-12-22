String compactNum(num value) {
  final n = value.toDouble();
  if (n >= 1000000) return '${(n / 1000000).toStringAsFixed(1).replaceAll(RegExp(r'\.0$'), '')}M';
  if (n >= 1000) return '${(n / 1000).toStringAsFixed(1).replaceAll(RegExp(r'\.0$'), '')}K';
  return n.toInt().toString();
}

String formatCoins(int coins) {
  final digits = coins.toString();
  final buffer = StringBuffer();
  for (var i = 0; i < digits.length; i++) {
    if (i > 0 && (digits.length - i) % 3 == 0) buffer.write(',');
    buffer.write(digits[i]);
  }
  return buffer.toString();
}

String formatMoney(double amount, String currency) {
  final fixed = amount == amount.roundToDouble() ? amount.toStringAsFixed(0) : amount.toStringAsFixed(2);
  const symbols = {'USD': r'$', 'EUR': '€', 'GBP': '£', 'TRY': '₺', 'NGN': '₦', 'BRL': r'R$', 'INR': '₹'};
  final symbol = symbols[currency.toUpperCase()];
  return symbol == null ? '${currency.toUpperCase()} $fixed' : '$symbol$fixed';
}

String formatClock(int milliseconds) {
  final total = (milliseconds / 1000).floor();
  final minutes = (total ~/ 60).toString().padLeft(2, '0');
  final seconds = (total % 60).toString().padLeft(2, '0');
  return '$minutes:$seconds';
}

String formatDuration(int milliseconds) {
  final total = (milliseconds / 1000).floor();
  final hours = total ~/ 3600;
  final minutes = (total % 3600) ~/ 60;
  final seconds = total % 60;
  final mm = minutes.toString().padLeft(2, '0');
  final ss = seconds.toString().padLeft(2, '0');
  return hours > 0 ? '$hours:$mm:$ss' : '$mm:$ss';
}

String formatRelative(String? isoDate) {
  final date = isoDate == null ? null : DateTime.tryParse(isoDate)?.toLocal();
  if (date == null) return '';
  final diff = DateTime.now().difference(date);
  if (diff.inMinutes < 1) return 'just now';
  if (diff.inMinutes < 60) return '${diff.inMinutes}m ago';
  if (diff.inHours < 24) return '${diff.inHours}h ago';
  if (diff.inDays < 7) return '${diff.inDays}d ago';
  final y = date.year.toString().padLeft(4, '0');
  final m = date.month.toString().padLeft(2, '0');
  final d = date.day.toString().padLeft(2, '0');
  return '$y-$m-$d';
}

String formatDate(String? isoDate) {
  final date = isoDate == null ? null : DateTime.tryParse(isoDate)?.toLocal();
  if (date == null) return '';
  final y = date.year.toString().padLeft(4, '0');
  final m = date.month.toString().padLeft(2, '0');
  final d = date.day.toString().padLeft(2, '0');
  return '$y-$m-$d';
}
