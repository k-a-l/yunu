/**
 * config.js — the single place to edit the portfolio.
 *
 * • Swap a photograph: replace the file in assets/images/ (keep the name),
 *   or point `src` at a new file and update width / height.
 * • `position` is the CSS object-position focal point used when a photo is cropped.
 * • `ratio` (width ÷ height) controls how a photo is framed in the gallery.
 * • Gallery `tags` must match a category id below.
 * • Text values here are applied to the page at load (index.html keeps the
 *   same copy for search engines — update both if you rewrite a line).
 */

export const CONFIG = {
  site: {
    url: 'https://yunishadhungana.com.np/',
    title: 'Yuneesha Dhungana | Personal Portfolio',
    year: 2026,
  },

  person: {
    displayName: 'Yuneesha Dhungana',
    firstName: 'Yuneesha',
    lastName: 'Dhungana',
    alsoKnownAs: 'Yunisha Dhungana',
    role: 'Content Creator',
  },

  content: {
    introTagline: 'Elegance in every frame.',
    tagline: 'Elegance in every frame. A story in every moment.',
    heroQuoteA: "Some people don't need a spotlight.",
    heroQuoteB: 'They naturally become one.',
    heroSub: 'A collection of moments, memories, and expressions.',
    aboutBody:
      'Every photograph captures a moment, but some moments reveal something more. A personality, a feeling, a little glimpse of individuality.',
    aboutBodyEnd: 'This is a collection of those moments.',
    storyLineA: 'Not every beautiful thing',
    storyLineB: 'needs an explanation.',
    footerThanks: 'Thank you for being here.',
    // Editorial phrases used in the moving ribbon
    phrases: [
      'A little world of her own',
      'Beauty beyond the ordinary',
      'Moments that become memories',
      'Grace, naturally',
      'The art of being yourself',
    ],
  },

  /* Photographs used outside the gallery */
  images: {
    hero: {
      src: 'assets/images/hero.jpg',
      width: 960,
      height: 1280,
      position: '50% 28%',
      alt: 'Yuneesha Dhungana in an ivory saree with pink florals, smiling softly beside a black gate hung with marigold garlands.',
      lqip: 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAA4KCw0LCQ4NDA0QDw4RFiQXFhQUFiwgIRokNC43NjMuMjI6QVNGOj1OPjIySGJJTlZYXV5dOEVmbWVabFNbXVn/2wBDAQ8QEBYTFioXFypZOzI7WVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVn/wAARCAAQAAwDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAwH/xAAgEAABAwQCAwAAAAAAAAAAAAACAQMRAAQSIQUGFUGB/8QAFAEBAAAAAAAAAAAAAAAAAAAAA//EABYRAQEBAAAAAAAAAAAAAAAAAAECAP/aAAwDAQACEQMRAD8ABnm23kNW0uCQdxltflXyDjgiSRCikZDK0PVREbJ40jLKF1RXMMvk36GhuQzwb//Z',
    },
    aboutMain: {
      src: 'assets/images/portrait-01.jpg',
      width: 904,
      height: 1280,
      position: '50% 30%',
      alt: 'Yuneesha in a blush-pink embroidered saree, standing at a bridge railing with green hills and a cloudy sky behind her.',
      lqip: 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAA4KCw0LCQ4NDA0QDw4RFiQXFhQUFiwgIRokNC43NjMuMjI6QVNGOj1OPjIySGJJTlZYXV5dOEVmbWVabFNbXVn/2wBDAQ8QEBYTFioXFypZOzI7WVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVn/wAARCAARAAwDASIAAhEBAxEB/8QAGAAAAgMAAAAAAAAAAAAAAAAAAAUDBAb/xAAgEAACAgICAgMAAAAAAAAAAAABAgADBBEFEjEzITRy/8QAFgEBAQEAAAAAAAAAAAAAAAAAAwEC/8QAGxEAAgIDAQAAAAAAAAAAAAAAAAECAxExMkH/2gAMAwEAAhEDEQA/AHOVz6dnUVWt0OiV8SoeZBPxi2GR4mLbh2Wq4HVxsOPBi4rerMukOmI9hEOV0/CuvCTNDf8AVaJD7LP2YQmFsazhH//Z',
    },
    aboutSupport: {
      src: 'assets/images/portrait-02.jpg',
      width: 746,
      height: 1280,
      position: '100% 42%',
      alt: 'Black-and-white portrait of Yuneesha holding bouquets of lilies and gerberas, glancing to the side with a smile.',
      lqip: 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAA4KCw0LCQ4NDA0QDw4RFiQXFhQUFiwgIRokNC43NjMuMjI6QVNGOj1OPjIySGJJTlZYXV5dOEVmbWVabFNbXVn/2wBDAQ8QEBYTFioXFypZOzI7WVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVn/wAARCAAVAAwDASIAAhEBAxEB/8QAGAAAAwEBAAAAAAAAAAAAAAAAAAIEAwX/xAAjEAACAQMDBAMAAAAAAAAAAAABAgMABBEFITEGEhNRJDKR/8QAFAEBAAAAAAAAAAAAAAAAAAAAAP/EABQRAQAAAAAAAAAAAAAAAAAAAAD/2gAMAwEAAhEDEQA/AK4Vt10m2lnjcpK5GByNqWbR7NZWCoGUHYmkXUgba1Cx90P25yuRtnNajTL6++QrlO/kH3+0EHTcqv08FkjDeMsBk+64V5qd5bz+OO4kVVA2DECiig//2Q==',
    },
    story: {
      src: 'assets/images/gallery-01.jpg',
      width: 960,
      height: 1280,
      position: '50% 54%',
      alt: 'Yuneesha seen from behind in a floral dress, looking out over a blue lake and green hills beneath a wide, cloud-swept sky.',
      lqip: 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAA4KCw0LCQ4NDA0QDw4RFiQXFhQUFiwgIRokNC43NjMuMjI6QVNGOj1OPjIySGJJTlZYXV5dOEVmbWVabFNbXVn/2wBDAQ8QEBYTFioXFypZOzI7WVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVn/wAARCAAQAAwDASIAAhEBAxEB/8QAFwAAAwEAAAAAAAAAAAAAAAAAAgQFBv/EAB4QAAICAwADAQAAAAAAAAAAAAIDAREABCEFEzFB/8QAFQEBAQAAAAAAAAAAAAAAAAAAAwT/xAAaEQACAgMAAAAAAAAAAAAAAAAAAQQREhRR/9oADAMBAAIRAxEAPwCwM6q9aUtYohu4s7qcTXqePke7Iff3M+4N4CWhiiJcTFHHe4LW7WufrJcny7gfuIpfCfTTrI//2Q==',
    },
  },

  /* Gallery filters — only categories that make sense for the photographs */
  categories: [
    { id: 'all', label: 'All' },
    { id: 'portraits', label: 'Portraits' },
    { id: 'moments', label: 'Moments' },
    { id: 'memories', label: 'Memories' },
    { id: 'favorites', label: 'Favorites' },
  ],

  /* The gallery — every photograph, in display order */
  gallery: [
    {
      src: 'assets/images/hero.jpg',
      width: 960,
      height: 1280,
      ratio: 0.75,
      position: '50% 30%',
      title: 'In Marigold Season',
      meta: 'Portrait · Festive',
      tags: ['portraits', 'memories', 'favorites'],
      alt: 'Yuneesha Dhungana in an ivory saree with pink florals, smiling softly beside a black gate hung with marigold garlands.',
      lqip: 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAA4KCw0LCQ4NDA0QDw4RFiQXFhQUFiwgIRokNC43NjMuMjI6QVNGOj1OPjIySGJJTlZYXV5dOEVmbWVabFNbXVn/2wBDAQ8QEBYTFioXFypZOzI7WVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVn/wAARCAAQAAwDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAwH/xAAgEAABAwQCAwAAAAAAAAAAAAACAQMRAAQSIQUGFUGB/8QAFAEBAAAAAAAAAAAAAAAAAAAAA//EABYRAQEBAAAAAAAAAAAAAAAAAAECAP/aAAwDAQACEQMRAD8ABnm23kNW0uCQdxltflXyDjgiSRCikZDK0PVREbJ40jLKF1RXMMvk36GhuQzwb//Z',
    },
    {
      src: 'assets/images/portrait-02.jpg',
      width: 746,
      height: 1280,
      ratio: 0.5,
      position: '100% 45%',
      title: 'Monochrome, in Bloom',
      meta: 'Portrait · Celebration',
      tags: ['portraits', 'memories', 'favorites'],
      alt: 'Black-and-white portrait of Yuneesha holding bouquets of lilies and gerberas, glancing to the side with a smile.',
      lqip: 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAA4KCw0LCQ4NDA0QDw4RFiQXFhQUFiwgIRokNC43NjMuMjI6QVNGOj1OPjIySGJJTlZYXV5dOEVmbWVabFNbXVn/2wBDAQ8QEBYTFioXFypZOzI7WVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVn/wAARCAAVAAwDASIAAhEBAxEB/8QAGAAAAwEBAAAAAAAAAAAAAAAAAAIEAwX/xAAjEAACAQMDBAMAAAAAAAAAAAABAgMABBEFITEGEhNRJDKR/8QAFAEBAAAAAAAAAAAAAAAAAAAAAP/EABQRAQAAAAAAAAAAAAAAAAAAAAD/2gAMAwEAAhEDEQA/AK4Vt10m2lnjcpK5GByNqWbR7NZWCoGUHYmkXUgba1Cx90P25yuRtnNajTL6++QrlO/kH3+0EHTcqv08FkjDeMsBk+64V5qd5bz+OO4kVVA2DECiig//2Q==',
    },
    {
      src: 'assets/images/gallery-01.jpg',
      width: 960,
      height: 1280,
      ratio: 0.8,
      position: '50% 55%',
      title: 'Where the Lake Meets the Sky',
      meta: 'Moment · Outdoors',
      tags: ['moments', 'favorites'],
      alt: 'Yuneesha seen from behind in a floral dress, looking out over a blue lake and green hills beneath a wide, cloud-swept sky.',
      lqip: 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAA4KCw0LCQ4NDA0QDw4RFiQXFhQUFiwgIRokNC43NjMuMjI6QVNGOj1OPjIySGJJTlZYXV5dOEVmbWVabFNbXVn/2wBDAQ8QEBYTFioXFypZOzI7WVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVn/wAARCAAQAAwDASIAAhEBAxEB/8QAFwAAAwEAAAAAAAAAAAAAAAAAAgQFBv/EAB4QAAICAwADAQAAAAAAAAAAAAIDAREABCEFEzFB/8QAFQEBAQAAAAAAAAAAAAAAAAAAAwT/xAAaEQACAgMAAAAAAAAAAAAAAAAAAQQREhRR/9oADAMBAAIRAxEAPwCwM6q9aUtYohu4s7qcTXqePke7Iff3M+4N4CWhiiJcTFHHe4LW7WufrJcny7gfuIpfCfTTrI//2Q==',
    },
    {
      src: 'assets/images/portrait-01.jpg',
      width: 904,
      height: 1280,
      ratio: 0.706,
      position: '50% 35%',
      title: 'A Study in Blush',
      meta: 'Portrait',
      tags: ['portraits', 'favorites'],
      alt: 'Yuneesha in a blush-pink embroidered saree, standing at a bridge railing with green hills and a cloudy sky behind her.',
      lqip: 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAA4KCw0LCQ4NDA0QDw4RFiQXFhQUFiwgIRokNC43NjMuMjI6QVNGOj1OPjIySGJJTlZYXV5dOEVmbWVabFNbXVn/2wBDAQ8QEBYTFioXFypZOzI7WVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVn/wAARCAARAAwDASIAAhEBAxEB/8QAGAAAAgMAAAAAAAAAAAAAAAAAAAUDBAb/xAAgEAACAgICAgMAAAAAAAAAAAABAgADBBEFEjEzITRy/8QAFgEBAQEAAAAAAAAAAAAAAAAAAwEC/8QAGxEAAgIDAQAAAAAAAAAAAAAAAAECAxExMkH/2gAMAwEAAhEDEQA/AHOVz6dnUVWt0OiV8SoeZBPxi2GR4mLbh2Wq4HVxsOPBi4rerMukOmI9hEOV0/CuvCTNDf8AVaJD7LP2YQmFsazhH//Z',
    },
    {
      src: 'assets/images/gallery-03.jpg',
      width: 960,
      height: 1280,
      ratio: 1,
      position: '50% 55%',
      title: 'Candles & Wishes',
      meta: 'Memory · Celebration',
      tags: ['memories', 'moments'],
      alt: 'Yuneesha in a black dress resting her chin on her hands beside a candle-lit cake and a bouquet of flowers.',
      lqip: 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAA4KCw0LCQ4NDA0QDw4RFiQXFhQUFiwgIRokNC43NjMuMjI6QVNGOj1OPjIySGJJTlZYXV5dOEVmbWVabFNbXVn/2wBDAQ8QEBYTFioXFypZOzI7WVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVn/wAARCAAQAAwDASIAAhEBAxEB/8QAFgABAQEAAAAAAAAAAAAAAAAABAMF/8QAHxAAAQMEAwEAAAAAAAAAAAAAAQIDBAAFERITIUEx/8QAFQEBAQAAAAAAAAAAAAAAAAAAAQP/xAAZEQEAAgMAAAAAAAAAAAAAAAABAAIREiH/2gAMAwEAAhEDEQA/AM6PFclRm3OXVtecY+0yPebhCZTHTGDgR1tg91SAhuNbW2tVF5A1C/CKHIcml04cCR4BQKvZXSuJ/9k=',
    },
    {
      src: 'assets/images/gallery-04.jpg',
      width: 960,
      height: 1280,
      ratio: 0.75,
      position: '45% 30%',
      title: 'Among the Bamboo',
      meta: 'Portrait · Festive',
      tags: ['portraits', 'memories'],
      alt: 'Yuneesha in an ivory kurta with a pink mirror-work yoke and a red tika, standing in front of bamboo leaves.',
      lqip: 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAA4KCw0LCQ4NDA0QDw4RFiQXFhQUFiwgIRokNC43NjMuMjI6QVNGOj1OPjIySGJJTlZYXV5dOEVmbWVabFNbXVn/2wBDAQ8QEBYTFioXFypZOzI7WVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVn/wAARCAAQAAwDASIAAhEBAxEB/8QAFgABAQEAAAAAAAAAAAAAAAAABgIF/8QAIRAAAgEDAwUAAAAAAAAAAAAAAQIDAAQREiExBRMUQVH/xAAVAQEBAAAAAAAAAAAAAAAAAAABBP/EABgRAQEAAwAAAAAAAAAAAAAAAAEAAhEh/9oADAMBAAIRAxEAPwCL3LTEHJHIA+Vn94LsFNLekrbyCWKdtbopctwAaGXiv5B0TEr63FSmGgl5f//Z',
    },
    {
      src: 'assets/images/gallery-02.jpg',
      width: 960,
      height: 1280,
      ratio: 0.75,
      position: '50% 32%',
      title: 'Sunlit, Unhurried',
      meta: 'Moment',
      tags: ['moments', 'portraits'],
      alt: 'Yuneesha in a floral dress, smiling with her head tilted, in front of a stone-walled cottage.',
      lqip: 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAA4KCw0LCQ4NDA0QDw4RFiQXFhQUFiwgIRokNC43NjMuMjI6QVNGOj1OPjIySGJJTlZYXV5dOEVmbWVabFNbXVn/2wBDAQ8QEBYTFioXFypZOzI7WVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVlZWVn/wAARCAAQAAwDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAABAP/xAAhEAACAQQCAgMAAAAAAAAAAAABAgMABBESBSEiMTJR0f/EABUBAQEAAAAAAAAAAAAAAAAAAAAC/8QAGhEAAgIDAAAAAAAAAAAAAAAAAAECERIhUf/aAAwDAQACEQMRAD8ARaJHDcCEWySSaBpGYZ+/yqJysGXVRbR6MVKlB7FFtuXifmbnEY0dcIw6PWT3RZbUySGRdQH8viKmMF0ZKtH/2Q==',
    },
  ],

  /* Social profiles — exact destinations (each opens in a new tab and gets a QR code) */
  social: [
    {
      id: 'facebook',
      platform: 'Facebook',
      handle: 'yunisha.dhungana.7',
      url: 'https://www.facebook.com/yunisha.dhungana.7',
      line: 'Say hello, and stay in touch',
    },
    {
      id: 'instagram',
      platform: 'Instagram',
      handle: '@___yunisha.d',
      url: 'https://www.instagram.com/___yunisha.d',
      line: 'Moments, as they happen',
      featured: true,
    },
    {
      id: 'tiktok',
      platform: 'TikTok',
      handle: '@__yunisha.d',
      url: 'https://www.tiktok.com/@__yunisha.d',
      line: 'Little stories, in motion',
    },
  ],
};

export default CONFIG;
