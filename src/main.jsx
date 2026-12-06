import React from 'react';
import ReactDOM from 'react-dom/client';
import { createBrowserRouter, RouterProvider } from 'react-router-dom';
import { AuthProvider } from './context/AuthContext';
import App from './App.jsx';
import HomePage from './pages/HomePage.jsx';
import LoginPage from './pages/LoginPage.jsx';
import RegisterPage from './pages/RegisterPage.jsx';
import ItemBrowsingPage from './pages/ItemBrowsingPage.jsx';
import ItemDetailsPage from './pages/ItemDetailsPage.jsx';
import AddItemPage from './pages/AddItemPage.jsx';
import EditItemPage from './pages/EditItemPage.jsx'; // Import the new page
import DashboardPage from './pages/DashboardPage.jsx';
import ProfilePage from './pages/ProfilePage.jsx';
import './index.css';

const router = createBrowserRouter([
  {
    path: '/',
    element: <App />,
    children: [
      { index: true, element: <HomePage /> },
      { path: 'login', element: <LoginPage /> },
      { path: 'register', element: <RegisterPage /> },
      { path: 'items', element: <ItemBrowsingPage /> },
      { path: 'item/:itemId', element: <ItemDetailsPage /> },
      { path: 'add-item', element: <AddItemPage /> },
      { path: 'edit-item/:itemId', element: <EditItemPage /> }, // Add the new route
      { path: 'dashboard', element: <DashboardPage /> },
      { path: 'profile', element: <ProfilePage /> },
    ],
  },
]);

ReactDOM.createRoot(document.getElementById('root')).render(
  <React.StrictMode>
    <AuthProvider>
      <RouterProvider router={router} />
    </AuthProvider>
  </React.StrictMode>
);