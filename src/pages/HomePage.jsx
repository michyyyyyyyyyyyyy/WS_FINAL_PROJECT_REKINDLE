import React from 'react';
import Hero from '../components/Hero';
import HowItWorks from '../components/HowItWorks';
import FeaturedItems from '../components/FeaturedItems';
import Newsletter from '../components/Newsletter';

const HomePage = () => {
  return (
    <>
      <Hero />
      <HowItWorks />
      <FeaturedItems />
      <Newsletter />
    </>
  );
};

export default HomePage;
