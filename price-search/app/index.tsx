import React, { useState, useRef, useEffect } from 'react';
import { View, Text, StyleSheet, TouchableOpacity, Alert, SafeAreaView, Dimensions, ImageBackground } from 'react-native';
import { CameraView, useCameraPermissions } from 'expo-camera';
import ViewShot from 'react-native-view-shot';
import * as Sharing from 'expo-sharing';
import { Crosshair, ShareProp, Share2, RefreshCcw, Orbit } from 'lucide-react-native';
import { generateScouterResult, ScouterResult } from '../lib/generator';

type AppState = 'CAMERA' | 'SCANNING' | 'RESULT';

export default function ScouterScreen() {
  const [permission, requestPermission] = useCameraPermissions();
  const [appState, setAppState] = useState<AppState>('CAMERA');
  const [capturedPhoto, setCapturedPhoto] = useState<string | null>(null);
  const [scanNumber, setScanNumber] = useState<number>(0);
  const [result, setResult] = useState<ScouterResult | null>(null);
  
  const cameraRef = useRef<any>(null);
  const viewShotRef = useRef<any>(null);

  // カメラ権限チェック
  if (!permission) return <View style={styles.container} />;
  
  if (!permission.granted) {
    return (
      <View style={styles.container}>
        <Text style={styles.permissionText}>カメラへのアクセスを許可してください</Text>
        <TouchableOpacity style={styles.cyberButton} onPress={requestPermission}>
          <Text style={styles.cyberButtonText}>GRANT ACCESS</Text>
        </TouchableOpacity>
      </View>
    );
  }

  const handleScan = async () => {
    if (!cameraRef.current) return;
    
    try {
      const photo = await cameraRef.current.takePictureAsync({
        quality: 0.7,
        base64: false,
      });
      setCapturedPhoto(photo.uri);
      
      // スキャン演出開始
      setAppState('SCANNING');
      
      // パラパラアニメーション (1.5秒間)
      let interval = setInterval(() => {
        setScanNumber(Math.floor(Math.random() * 999999));
      }, 50);

      setTimeout(() => {
        clearInterval(interval);
        // 結果生成
        const finalResult = generateScouterResult();
        setResult(finalResult);
        setScanNumber(finalResult.combatPower);
        setAppState('RESULT');
      }, 1500);
      
    } catch (e) {
      Alert.alert('Error', 'スキャンに失敗しました');
    }
  };

  const handleShare = async () => {
    if (!viewShotRef.current) return;
    try {
      const uri = await viewShotRef.current.capture();
      await Sharing.shareAsync(uri, {
        dialogTitle: '戦闘力をシェア！',
        mimeType: 'image/png',
      });
    } catch (e) {
      Alert.alert('Error', '画像の共有に失敗しました');
    }
  };

  const handleReset = () => {
    setCapturedPhoto(null);
    setResult(null);
    setScanNumber(0);
    setAppState('CAMERA');
  };

  return (
    <SafeAreaView style={styles.container}>
      {appState === 'CAMERA' && (
        <View style={styles.cameraContainer}>
          <CameraView style={styles.camera} facing="back" ref={cameraRef}>
            {/* AR風のターゲットUI */}
            <View style={styles.reticleContainer}>
              <View style={styles.reticleCornerTopLeft} />
              <View style={styles.reticleCornerTopRight} />
              <View style={styles.reticleCornerBottomLeft} />
              <View style={styles.reticleCornerBottomRight} />
              <Crosshair color="#00FFFF" size={64} opacity={0.7} />
              <Text style={styles.arText}>SYSTEM_READY // AWAITING_TARGET</Text>
            </View>
          </CameraView>
          
          <TouchableOpacity style={styles.scanButton} onPress={handleScan}>
            <Orbit color="#000" size={32} />
            <Text style={styles.scanButtonText}>SCAN TARGET</Text>
          </TouchableOpacity>
        </View>
      )}

      {appState === 'SCANNING' && capturedPhoto && (
        <ImageBackground source={{ uri: capturedPhoto }} style={styles.camera}>
          <View style={styles.scanningOverlay}>
            <Text style={styles.scanningAlert}>ANALYZING...</Text>
            <Text style={[styles.cyberPowerText, { color: '#FF00FF' }]}>
              {scanNumber.toLocaleString()}
            </Text>
            <Text style={styles.arText}>CALCULATING COMBAT POWER</Text>
          </View>
        </ImageBackground>
      )}

      {appState === 'RESULT' && result && capturedPhoto && (
        <View style={styles.resultContainer}>
          {/* ViewShotでトレカ風UI全体をキャプチャ */}
          <ViewShot ref={viewShotRef} options={{ format: 'png', quality: 1.0 }} style={styles.cardWrapper}>
            <ImageBackground source={{ uri: capturedPhoto }} style={styles.cardBackground} imageStyle={{ opacity: 0.6 }}>
              <View style={[styles.cardBorder, { borderColor: result.rarityColor }]}>
                <View style={styles.cardHeader}>
                  <Text style={[styles.rarityLabel, { color: result.rarityColor }]}>RANK: {result.rarity}</Text>
                  <Text style={styles.classLabel}>{result.class}</Text>
                </View>
                
                <View style={styles.cardCenter}>
                  <Text style={styles.powerLabel}>COMBAT POWER</Text>
                  <Text style={[styles.powerValue, { color: result.rarityColor, textShadowColor: result.rarityColor }]}>
                    {result.combatPower.toLocaleString()}
                  </Text>
                </View>

                <View style={styles.cardFooter}>
                  <Text style={styles.skillLabel}>MAIN HACK / SKILL</Text>
                  <Text style={styles.skillValue}>{result.skill}</Text>
                </View>
              </View>
            </ImageBackground>
          </ViewShot>

          <View style={styles.actionRow}>
            <TouchableOpacity style={styles.actionButton} onPress={handleReset}>
              <RefreshCcw color="#FFF" />
              <Text style={styles.actionText}>RESCAN</Text>
            </TouchableOpacity>
            
            <TouchableOpacity style={[styles.actionButton, { backgroundColor: result.rarityColor }]} onPress={handleShare}>
              <Share2 color="#000" />
              <Text style={[styles.actionText, { color: '#000' }]}>SHARE TO NET</Text>
            </TouchableOpacity>
          </View>
        </View>
      )}
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: '#050510',
    justifyContent: 'center',
  },
  permissionText: {
    color: '#00FFFF',
    textAlign: 'center',
    marginBottom: 20,
    fontFamily: 'monospace',
  },
  cyberButton: {
    backgroundColor: '#00FFFF',
    padding: 16,
    marginHorizontal: 40,
    alignItems: 'center',
    borderWidth: 1,
    borderColor: '#FFF',
  },
  cyberButtonText: {
    color: '#000',
    fontWeight: 'bold',
    fontFamily: 'monospace',
  },
  cameraContainer: {
    flex: 1,
  },
  camera: {
    flex: 1,
  },
  reticleContainer: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
    backgroundColor: 'rgba(0,255,255,0.05)',
  },
  reticleCornerTopLeft: { position: 'absolute', top: '20%', left: '10%', width: 40, height: 40, borderTopWidth: 4, borderLeftWidth: 4, borderColor: '#00FFFF' },
  reticleCornerTopRight: { position: 'absolute', top: '20%', right: '10%', width: 40, height: 40, borderTopWidth: 4, borderRightWidth: 4, borderColor: '#00FFFF' },
  reticleCornerBottomLeft: { position: 'absolute', bottom: '20%', left: '10%', width: 40, height: 40, borderBottomWidth: 4, borderLeftWidth: 4, borderColor: '#00FFFF' },
  reticleCornerBottomRight: { position: 'absolute', bottom: '20%', right: '10%', width: 40, height: 40, borderBottomWidth: 4, borderRightWidth: 4, borderColor: '#00FFFF' },
  arText: {
    color: '#00FFFF',
    fontFamily: 'monospace',
    marginTop: 20,
    backgroundColor: 'rgba(0,0,0,0.5)',
    paddingHorizontal: 8,
  },
  scanButton: {
    position: 'absolute',
    bottom: 40,
    alignSelf: 'center',
    backgroundColor: '#00FFFF',
    flexDirection: 'row',
    alignItems: 'center',
    paddingVertical: 16,
    paddingHorizontal: 32,
    borderRadius: 8,
    borderWidth: 2,
    borderColor: '#FFF',
  },
  scanButtonText: {
    color: '#000',
    fontWeight: '900',
    fontSize: 18,
    marginLeft: 12,
    fontFamily: 'monospace',
  },
  scanningOverlay: {
    flex: 1,
    backgroundColor: 'rgba(0,0,0,0.7)',
    justifyContent: 'center',
    alignItems: 'center',
  },
  scanningAlert: {
    color: '#FF00FF',
    fontSize: 24,
    fontWeight: 'bold',
    fontFamily: 'monospace',
    marginBottom: 20,
  },
  cyberPowerText: {
    fontSize: 64,
    fontWeight: '900',
    fontFamily: 'monospace',
    textShadowOffset: { width: 0, height: 0 },
    textShadowRadius: 20,
  },
  resultContainer: {
    flex: 1,
    padding: 20,
    backgroundColor: '#050510',
  },
  cardWrapper: {
    flex: 1,
    marginBottom: 20,
    backgroundColor: '#000',
    borderRadius: 16,
    overflow: 'hidden',
    borderWidth: 4,
    borderColor: '#333',
  },
  cardBackground: {
    flex: 1,
    padding: 16,
    justifyContent: 'space-between',
  },
  cardBorder: {
    flex: 1,
    borderWidth: 2,
    padding: 16,
    justifyContent: 'space-between',
    backgroundColor: 'rgba(0,0,0,0.4)',
  },
  cardHeader: {
    borderBottomWidth: 1,
    borderColor: 'rgba(255,255,255,0.2)',
    paddingBottom: 12,
  },
  rarityLabel: {
    fontSize: 24,
    fontWeight: '900',
    fontFamily: 'monospace',
    textShadowOffset: { width: 0, height: 0 },
    textShadowRadius: 10,
  },
  classLabel: {
    fontSize: 16,
    color: '#FFF',
    fontFamily: 'monospace',
    marginTop: 4,
  },
  cardCenter: {
    alignItems: 'center',
  },
  powerLabel: {
    color: '#AAA',
    fontSize: 14,
    fontFamily: 'monospace',
    letterSpacing: 2,
  },
  powerValue: {
    fontSize: 56,
    fontWeight: '900',
    fontFamily: 'monospace',
    textShadowOffset: { width: 0, height: 0 },
    textShadowRadius: 15,
  },
  cardFooter: {
    backgroundColor: 'rgba(0,255,255,0.1)',
    padding: 12,
    borderLeftWidth: 4,
    borderColor: '#00FFFF',
  },
  skillLabel: {
    color: '#00FFFF',
    fontSize: 12,
    fontFamily: 'monospace',
    marginBottom: 4,
  },
  skillValue: {
    color: '#FFF',
    fontSize: 18,
    fontWeight: 'bold',
  },
  actionRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
  },
  actionButton: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    padding: 16,
    backgroundColor: '#1E1E1E',
    borderRadius: 8,
    marginHorizontal: 8,
  },
  actionText: {
    color: '#FFF',
    fontWeight: 'bold',
    marginLeft: 8,
    fontFamily: 'monospace',
  },
});
