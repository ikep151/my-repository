import { Stack } from 'expo-router';
import { AppProvider } from '../store';
import { StatusBar } from 'expo-status-bar';

export default function RootLayout() {
  return (
    <AppProvider>
      <StatusBar style="light" />
      <Stack
        screenOptions={{
          headerStyle: { backgroundColor: '#1E1E1E' },
          headerTintColor: '#fff',
          headerTitleStyle: { fontWeight: 'bold' },
          contentStyle: { backgroundColor: '#121212' },
        }}
      >
        <Stack.Screen name="index" options={{ title: 'AI 出品価格チェッカー' }} />
        <Stack.Screen name="settings" options={{ title: '設定', presentation: 'modal' }} />
      </Stack>
    </AppProvider>
  );
}
