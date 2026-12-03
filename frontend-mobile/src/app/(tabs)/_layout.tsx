import { Tabs } from 'expo-router';
import { CircleUser, Clapperboard, House, Search, Tv, type LucideIcon } from 'lucide-react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { colors, fonts } from '@/theme';

const tabs: { name: string; title: string; icon: LucideIcon }[] = [
  { name: 'index', title: 'Inicio', icon: House },
  { name: 'peliculas', title: 'Películas', icon: Clapperboard },
  { name: 'series', title: 'Series', icon: Tv },
  { name: 'buscar', title: 'Buscar', icon: Search },
  { name: 'cuenta', title: 'Cuenta', icon: CircleUser },
];

export default function TabsLayout() {
  const { bottom } = useSafeAreaInsets();

  return (
    <Tabs
      screenOptions={{
        headerShown: false,
        tabBarHideOnKeyboard: true,
        tabBarActiveTintColor: colors.text,
        tabBarInactiveTintColor: colors.muted,
        tabBarLabelStyle: { fontFamily: fonts.medium, fontSize: 12, lineHeight: 16 },
        tabBarStyle: { height: 60 + bottom, backgroundColor: colors.deep, borderTopColor: colors.line },
        sceneStyle: { backgroundColor: colors.page },
      }}
    >
      {tabs.map(({ name, title, icon: Icon }) => (
        <Tabs.Screen
          key={name}
          name={name}
          options={{ title, tabBarIcon: ({ focused }) => <Icon size={22} strokeWidth={1.5} color={focused ? colors.accent : colors.muted} /> }}
        />
      ))}
    </Tabs>
  );
}
