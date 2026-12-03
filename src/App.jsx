import React from 'react';
import { Outlet } from 'react-router-dom';
import Header from './components/Header';
import Footer from './components/Footer';

function App() {
  return (
    <div className="App">
      <Header />
      <main>
        <Outlet /> {/* This will render the matched route component */}
      </main>
      <Footer />
    </div>
  );
}

export default App;