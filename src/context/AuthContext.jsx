import React, { createContext, useState, useContext } from 'react';

const AuthContext = createContext(null);

export const AuthProvider = ({ children }) => {
  const [user, setUser] = useState(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState(null);

  // --- We are modifying this function for demonstration ---
  const login = async (email, password) => {
    setLoading(true);
    setError(null);
    console.log("Attempting login for:", email);

    // Simulate a network delay
    await new Promise(resolve => setTimeout(resolve, 500));

    // This is a FAKE login logic for demonstration.
    // In a real app, this would be a fetch() call.
    try {
      // Check for a specific "student" email
      if (email.endsWith('@hcdc.edu.ph')) {
        setUser({
          fullName: 'Test Student',
          email: email,
          type: 'Student' // Assign Student type
        });
      } else if (email && password) {
        // Any other valid login is a "Community" member
        setUser({
          fullName: 'Test Community Member',
          email: email,
          type: 'Community' // Assign Community type
        });
      } else {
        throw new Error("Invalid email or password.");
      }
    } catch (err) {
      setError(err.message);
      throw err;
    } finally {
      setLoading(false);
    }
  };

  // The register function will now log in the user as a Community member by default
  const register = async (fullName, email, password) => {
    setLoading(true);
    setError(null);
    console.log("Registering and logging in:", email);
    await new Promise(resolve => setTimeout(resolve, 500));
    setUser({
      fullName: fullName,
      email: email,
      type: 'Community'
    });
    setLoading(false);
  };

  const logout = () => {
    setUser(null);
  };

  const value = { user, loading, error, login, register, logout };

  return (
    <AuthContext.Provider value={value}>
      {children}
    </AuthContext.Provider>
  );
};

export const useAuth = () => {
  return useContext(AuthContext);
};