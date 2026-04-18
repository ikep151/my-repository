import React, { useState } from 'react';
import { View, Text, TextInput, TouchableOpacity, StyleSheet, Alert } from 'react-native';
import { useAppContext } from '../store';
import { router } from 'expo-router';

export default function SettingsScreen() {
  const { apiKey, setApiKey } = useAppContext();
  const [key, setKey] = useState(apiKey);

  const handleSave = () => {
    if (!key.trim()) {
      Alert.alert('エラー', 'APIキーを入力してください');
      return;
    }
    setApiKey(key.trim());
    Alert.alert('保存しました', 'APIキーを保存しました', [
      { text: 'OK', onPress: () => router.back() }
    ]);
  };

  return (
    <View style={styles.container}>
      <Text style={styles.label}>Gemini API Key</Text>
      <TextInput
        style={styles.input}
        value={key}
        onChangeText={setKey}
        placeholder="AIzaSy..."
        placeholderTextColor="#888"
        secureTextEntry
      />
      <Text style={styles.helpText}>
        このアプリを利用するにはGemini APIキーが必要です。入力されたキーは端末内（AsyncStorage）にのみ保存されます。
      </Text>

      <TouchableOpacity style={styles.button} onPress={handleSave}>
        <Text style={styles.buttonText}>保存して戻る</Text>
      </TouchableOpacity>
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    padding: 20,
  },
  label: {
    fontSize: 16,
    color: '#E0E0E0',
    marginBottom: 8,
    fontWeight: 'bold',
  },
  input: {
    backgroundColor: '#1E1E1E',
    color: '#FFF',
    borderWidth: 1,
    borderColor: '#333',
    borderRadius: 8,
    padding: 12,
    fontSize: 16,
    marginBottom: 12,
  },
  helpText: {
    fontSize: 14,
    color: '#AAA',
    marginBottom: 24,
    lineHeight: 20,
  },
  button: {
    backgroundColor: '#007AFF',
    padding: 16,
    borderRadius: 8,
    alignItems: 'center',
  },
  buttonText: {
    color: '#FFF',
    fontSize: 16,
    fontWeight: 'bold',
  },
});
