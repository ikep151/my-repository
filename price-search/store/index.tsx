import React, { createContext, useContext, useState, useEffect } from 'react';
import AsyncStorage from '@react-native-async-storage/async-storage';

type AppContextType = {
  apiKey: string;
  setApiKey: (key: string) => void;
};

const AppContext = createContext<AppContextType>({ apiKey: '', setApiKey: () => {} });

export const AppProvider = ({ children }: { children: React.ReactNode }) => {
  const [apiKey, setApiKeyValue] = useState('');

  useEffect(() => {
    AsyncStorage.getItem('gemini_api_key').then((key) => {
      if (key) setApiKeyValue(key);
    });
  }, []);

  const setApiKey = async (key: string) => {
    setApiKeyValue(key);
    await AsyncStorage.setItem('gemini_api_key', key);
  };

  return (
    <AppContext.Provider value={{ apiKey, setApiKey }}>
      {children}
    </AppContext.Provider>
  );
};

export const useAppContext = () => useContext(AppContext);
