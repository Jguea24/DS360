import { useEffect } from 'react';
import { View } from 'react-native';
import { InstrumentSans_400Regular } from '@expo-google-fonts/instrument-sans/400Regular';
import { InstrumentSans_500Medium } from '@expo-google-fonts/instrument-sans/500Medium';
import { InstrumentSans_600SemiBold } from '@expo-google-fonts/instrument-sans/600SemiBold';
import { useFonts } from 'expo-font';
import { Stack } from 'expo-router';
import * as SplashScreen from 'expo-splash-screen';
import { StatusBar } from 'expo-status-bar';
import { Message } from '@/components/Feedback';
import { AuthProvider, useAuth } from '@/context/AuthContext';
import { colors } from '@/theme';

void SplashScreen.preventAutoHideAsync();

export default function RootLayout() {
  return (
    <AuthProvider>
      <StatusBar style="light" />
      <Screens />
    </AuthProvider>
  );
}

function Screens() {
  const { user, loading, startError, retry } = useAuth();
  const [fontsLoaded, fontsError] = useFonts({ InstrumentSans_400Regular, InstrumentSans_500Medium, InstrumentSans_600SemiBold });
  const ready = !loading && (fontsLoaded || !!fontsError);

  useEffect(() => {
    if (ready) SplashScreen.hide();
  }, [ready]);

  if (!ready) return <View style={{ flex: 1, backgroundColor: colors.deep }} />;
  if (startError) {
    return (
      <View style={{ flex: 1, backgroundColor: colors.page }}>
        <Message text={startError} action="Reintentar" onAction={retry} />
      </View>
    );
  }

  return (
    <Stack screenOptions={{ headerShown: false, orientation: 'portrait', contentStyle: { backgroundColor: colors.page } }}>
      <Stack.Protected guard={!!user}>
        <Stack.Screen name="(tabs)" />
        <Stack.Screen name="pelicula/[slug]" />
        <Stack.Screen name="serie/[slug]" />
        <Stack.Screen name="ver/[tipo]/[id]" options={{ orientation: 'all', animation: 'fade' }} />
        <Stack.Protected guard={user?.role === 'admin'}>
          <Stack.Screen name="admin/index" />
          <Stack.Screen name="admin/titulo" />
          <Stack.Screen name="admin/portada" />
        </Stack.Protected>
      </Stack.Protected>
      <Stack.Protected guard={!user}>
        <Stack.Screen name="login" />
        <Stack.Screen name="registro" />
      </Stack.Protected>
    </Stack>
  );
}
