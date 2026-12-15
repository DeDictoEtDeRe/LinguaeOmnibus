import {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useState,
  type ReactNode,
} from "react";
import type { MemberInfo } from "./types";
import {
  fetchCurrentMember,
  getStoredToken,
  loginMember,
  registerMember,
  clearStoredToken,
  storeToken,
} from "./api";

interface MembershipState {
  member: MemberInfo | null;
  token: string | null;
  loading: boolean;
  error: string | null;
  login: (email: string, password: string) => Promise<boolean>;
  register: (email: string, password: string) => Promise<boolean>;
  logout: () => void;
  isMember: boolean;
}

const MembershipContext = createContext<MembershipState | null>(null);

export const useMembership = (): MembershipState => {
  const context = useContext(MembershipContext);
  if (context === null) {
    throw new Error("useMembership must be used within MembershipProvider");
  }
  return context;
};

export const MembershipProvider = ({ children }: { children: ReactNode }) => {
  const [member, setMember] = useState<MemberInfo | null>(null);
  const [token, setToken] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    let active = true;
    const stored = getStoredToken();
    if (stored === null) {
      setLoading(false);
      return;
    }
    fetchCurrentMember(stored)
      .then((info) => {
        if (!active) return;
        setMember(info);
        setToken(stored);
      })
      .catch(() => {
        if (!active) return;
        clearStoredToken();
        setMember(null);
        setToken(null);
      })
      .finally(() => {
        if (active) setLoading(false);
      });
    return () => {
      active = false;
    };
  }, []);

  const login = useCallback(async (email: string, password: string): Promise<boolean> => {
    setError(null);
    try {
      const result = await loginMember(email, password);
      storeToken(result.token);
      setToken(result.token);
      setMember({ id: result.memberId, email: result.email, createdAt: "" });
      return true;
    } catch (requestError) {
      setError(requestError instanceof Error ? requestError.message : "Login failed.");
      return false;
    }
  }, []);

  const register = useCallback(async (email: string, password: string): Promise<boolean> => {
    setError(null);
    try {
      const result = await registerMember(email, password);
      storeToken(result.token);
      setToken(result.token);
      setMember({ id: result.memberId, email: result.email, createdAt: "" });
      return true;
    } catch (requestError) {
      setError(requestError instanceof Error ? requestError.message : "Registration failed.");
      return false;
    }
  }, []);

  const logout = useCallback(() => {
    clearStoredToken();
    setMember(null);
    setToken(null);
    setError(null);
  }, []);

  const value = useMemo<MembershipState>(
    () => ({
      member,
      token,
      loading,
      error,
      login,
      register,
      logout,
      isMember: member !== null && token !== null,
    }),
    [member, token, loading, error, login, register, logout],
  );

  return <MembershipContext.Provider value={value}>{children}</MembershipContext.Provider>;
};
