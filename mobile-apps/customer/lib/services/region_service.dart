import 'dart:convert';

import 'package:dio/dio.dart';
import 'package:eshop_plus/commons/models/store_region.dart';
import 'package:eshop_plus/core/api/apiEndPoints.dart';
import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

class RegionService {
  static const String selectedRegionCodeKey = 'muqtarin_selected_region_code';
  static const String selectedRegionPayloadKey =
      'muqtarin_selected_region_payload';
  static const String cachedRegionsKey = 'muqtarin_available_regions';

  static final RegionService instance = RegionService._internal();

  final Dio _dio;
  SharedPreferences? _prefs;

  final ValueNotifier<StoreRegion?> currentRegionNotifier =
      ValueNotifier<StoreRegion?>(null);

  List<StoreRegion> _availableRegions = List<StoreRegion>.from(
    StoreRegion.defaultRegions,
  );

  RegionService._internal({Dio? dio})
      : _dio = dio ??
            Dio(
              BaseOptions(
                connectTimeout: const Duration(seconds: 15),
                receiveTimeout: const Duration(seconds: 15),
                headers: const {'Accept': 'application/json'},
              ),
            );

  /// Constructor for dependency injection in tests.
  @visibleForTesting
  RegionService.testable({Dio? dio, SharedPreferences? prefs})
      : _dio = dio ?? Dio(),
        _prefs = prefs;

  bool get hasSelectedRegion {
    final code = _prefs?.getString(selectedRegionCodeKey);
    return code != null && code.trim().isNotEmpty;
  }

  String? get currentRegionCode =>
      currentRegionNotifier.value?.countryCode ??
      _prefs?.getString(selectedRegionCodeKey);

  StoreRegion? get currentRegion => currentRegionNotifier.value;

  List<StoreRegion> get availableRegions =>
      List<StoreRegion>.unmodifiable(_availableRegions);

  Future<void> init({SharedPreferences? prefs}) async {
    _prefs = prefs ?? _prefs ?? await SharedPreferences.getInstance();

    final cachedListRaw = _prefs?.getString(cachedRegionsKey);
    if (cachedListRaw != null && cachedListRaw.isNotEmpty) {
      try {
        final decoded = jsonDecode(cachedListRaw);
        if (decoded is List && decoded.isNotEmpty) {
          _availableRegions = decoded
              .whereType<Map<String, dynamic>>()
              .map(StoreRegion.fromJson)
              .toList();
        }
      } catch (_) {
        _availableRegions = List<StoreRegion>.from(StoreRegion.defaultRegions);
      }
    }

    final savedPayload = _prefs?.getString(selectedRegionPayloadKey);
    if (savedPayload != null && savedPayload.isNotEmpty) {
      try {
        final decoded = jsonDecode(savedPayload);
        if (decoded is Map<String, dynamic>) {
          currentRegionNotifier.value = StoreRegion.fromJson(decoded);
          return;
        }
      } catch (_) {
        // Fall back to resolving by stored country code below.
      }
    }

    final savedCode = _prefs?.getString(selectedRegionCodeKey);
    if (savedCode != null && savedCode.isNotEmpty) {
      currentRegionNotifier.value = _findByCode(savedCode);
    }
  }

  Future<List<StoreRegion>> fetchRegions({String? authToken}) async {
    try {
      final response = await _dio.get(
        ApiURL.getRegions,
        options: Options(headers: _buildHeaders(authToken: authToken)),
      );

      final data = response.data;
      if (data is Map<String, dynamic>) {
        final payload =
            data['data'] is Map<String, dynamic>
                ? data['data'] as Map<String, dynamic>
                : data;
        final regionsRaw = payload['regions'];
        if (regionsRaw is List && regionsRaw.isNotEmpty) {
          _availableRegions = regionsRaw
              .whereType<Map<String, dynamic>>()
              .map(StoreRegion.fromJson)
              .toList();

          await _prefs?.setString(
            cachedRegionsKey,
            jsonEncode(_availableRegions.map((r) => r.toJson()).toList()),
          );
        }

        // If user already chose a region, refresh its metadata from backend list.
        final savedCode = _prefs?.getString(selectedRegionCodeKey);
        if (savedCode != null && savedCode.isNotEmpty) {
          final refreshed = _findByCode(savedCode);
          if (refreshed != null) {
            currentRegionNotifier.value = refreshed;
            await _prefs?.setString(
              selectedRegionPayloadKey,
              jsonEncode(refreshed.toJson()),
            );
          }
        }
      }
    } catch (_) {
      // Preserve cached or built-in fallback regions on network failure.
    }

    return availableRegions;
  }

  Future<StoreRegion> selectRegion(
    String countryCode, {
    String? authToken,
    bool syncWithBackend = true,
  }) async {
    _prefs ??= await SharedPreferences.getInstance();

    final normalized = countryCode.trim().toUpperCase();
    StoreRegion? selected = _findByCode(normalized);

    if (syncWithBackend) {
      try {
        final response = await _dio.post(
          ApiURL.selectRegion,
          data: {'country_code': normalized},
          options: Options(headers: _buildHeaders(authToken: authToken)),
        );

        final data = response.data;
        if (data is Map<String, dynamic>) {
          final regionJson =
              data['data'] is Map<String, dynamic>
                  ? data['data'] as Map<String, dynamic>
                  : (data['region'] is Map<String, dynamic>
                      ? data['region'] as Map<String, dynamic>
                      : null);
          if (regionJson != null && regionJson['country_code'] != null) {
            selected = StoreRegion.fromJson(regionJson);
          }
        }
      } catch (_) {
        // Offline-resilient: fall back to local region object and persist locally.
      }
    }

    selected ??= StoreRegion.defaultRegions.first;

    await _prefs!.setString(selectedRegionCodeKey, selected.countryCode);
    await _prefs!.setString(
      selectedRegionPayloadKey,
      jsonEncode(selected.toJson()),
    );
    currentRegionNotifier.value = selected;

    return selected;
  }

  Future<void> clearSelection() async {
    _prefs ??= await SharedPreferences.getInstance();
    await _prefs!.remove(selectedRegionCodeKey);
    await _prefs!.remove(selectedRegionPayloadKey);
    currentRegionNotifier.value = null;
  }

  StoreRegion? _findByCode(String code) {
    final normalized = code.trim().toUpperCase();
    for (final region in _availableRegions) {
      if (region.countryCode.toUpperCase() == normalized) {
        return region;
      }
    }
    for (final region in StoreRegion.defaultRegions) {
      if (region.countryCode.toUpperCase() == normalized) {
        return region;
      }
    }
    return null;
  }

  Map<String, dynamic> _buildHeaders({String? authToken}) {
    final headers = <String, dynamic>{'Accept': 'application/json'};
    final code = currentRegionCode;
    if (code != null && code.isNotEmpty) {
      headers['X-Store-Region'] = code;
    }
    if (authToken != null && authToken.isNotEmpty) {
      headers['Authorization'] = 'Bearer $authToken';
    }
    return headers;
  }
}
