/// Returns true when the installed app is older than the version required by
/// the backend (`/app/config` → `update.version_code`).
///
/// Android version codes are plain integers ("7"), iOS uses semantic versions
/// ("1.0.0"); both formats are supported.
bool isVersionOutdated({
  required String remote,
  required String installedVersion,
  required int installedBuildNumber,
}) {
  final remoteValue = remote.trim();
  if (remoteValue.isEmpty) return false;

  final remoteBuild = int.tryParse(remoteValue);
  if (remoteBuild != null) {
    return installedBuildNumber < remoteBuild;
  }

  final remoteParts = _versionParts(remoteValue);
  final localParts = _versionParts(installedVersion);
  for (var i = 0; i < 3; i++) {
    final remotePart = i < remoteParts.length ? remoteParts[i] : 0;
    final localPart = i < localParts.length ? localParts[i] : 0;
    if (localPart != remotePart) return localPart < remotePart;
  }
  return false;
}

List<int> _versionParts(String value) => value
    .split(RegExp(r'[.+-]'))
    .map((part) => int.tryParse(part.replaceAll(RegExp(r'[^0-9]'), '')) ?? 0)
    .toList();
