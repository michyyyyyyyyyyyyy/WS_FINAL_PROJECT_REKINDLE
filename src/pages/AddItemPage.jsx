import React, { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { apiRequest, toFormData } from '../api';
import { useAuth } from '../context/AuthContext';
import './AddItemPage.css';

const AddItemPage = () => {
  const navigate = useNavigate();
  const { user, loading: authLoading } = useAuth();
  const [formData, setFormData] = useState({
    title: '',
    description: '',
    category: '',
    condition: '',
    meeting_place: '',
    contact_number: '',
    facebook_url: '',
    visibility: 'community',
    image: null,
  });
  const [errors, setErrors] = useState({});
  const [submitting, setSubmitting] = useState(false);
  const [submitError, setSubmitError] = useState('');

  useEffect(() => {
    if (!authLoading && !user) {
      navigate('/login', { replace: true });
    }
  }, [authLoading, user, navigate]);

  const validate = () => {
    const newErrors = {};
    if (!formData.title) newErrors.title = 'Item title is required.';
    if (!formData.description) newErrors.description = 'Description is required.';
    if (!formData.category) newErrors.category = 'Please select a category.';
    if (!formData.condition) newErrors.condition = 'Please select the item condition.';
    if (!formData.meeting_place.trim()) newErrors.meeting_place = 'Please provide a meeting place.';
    if (!formData.contact_number.trim()) newErrors.contact_number = 'Please provide a contact number.';
    if (!formData.facebook_url.trim()) newErrors.facebook_url = 'Please provide a Facebook profile link.';
    return newErrors;
  };

  const handleChange = (e) => {
    const { id, value, type, name } = e.target;
    if (type === 'radio') {
      setFormData({ ...formData, [name]: value });
    } else {
      setFormData({ ...formData, [id]: value });
    }
  };

  const handleFileChange = (e) => {
    setFormData({ ...formData, image: e.target.files[0] });
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    const validationErrors = validate();
    setErrors(validationErrors);
    setSubmitError('');

    if (Object.keys(validationErrors).length === 0) {
      setSubmitting(true);
      try {
        const { item } = await apiRequest('/api/items/create.php', {
          method: 'POST',
          body: toFormData({
            title: formData.title,
            description: formData.description,
            category: formData.category,
            condition: formData.condition,
            meeting_place: formData.meeting_place,
            contact_number: formData.contact_number,
            facebook_url: formData.facebook_url,
            visibility: formData.visibility,
            photo: formData.image,
          }),
        });
        navigate(`/item/${item.id}`);
      } catch (err) {
        setSubmitError(err.message);
        setErrors(err.errors || {});
      } finally {
        setSubmitting(false);
      }
    }
  };

  if (authLoading) {
    return <div className="add-item-page"><div className="container"><p role="status">Checking your account...</p></div></div>;
  }
  if (!user) {
    return null;
  }

  return (
    <div className="add-item-page">
      <div className="container">
        <header className="add-item-header">
          <h1>Share a New Item</h1>
          <p>Fill out the details below to list your item on REKINDLE.</p>
        </header>

        <form className="add-item-form" onSubmit={handleSubmit} noValidate>
          <div className="form-section">
            <div className="input-group">
              <label htmlFor="title">Item Title</label>
              <input 
                type="text" 
                id="title" 
                placeholder="e.g., Classic Acoustic Guitar" 
                value={formData.title}
                onChange={handleChange}
                className={errors.title ? 'is-invalid' : ''}
              />
              {errors.title && <p className="error-message">{errors.title}</p>}
            </div>

            <div className="input-group">
              <label htmlFor="description">Description</label>
              <textarea 
                id="description" 
                rows="6" 
                placeholder="Describe the item, its condition, and any other relevant details." 
                value={formData.description}
                onChange={handleChange}
                className={errors.description ? 'is-invalid' : ''}
              ></textarea>
              {errors.description && <p className="error-message">{errors.description}</p>}
            </div>
          </div>

          <div className="form-section">
            <div className="input-group">
              <label htmlFor="category">Category</label>
              <select 
                id="category" 
                value={formData.category}
                onChange={handleChange}
                className={errors.category ? 'is-invalid' : ''}
              >
                <option value="" disabled>Select a category</option>
                <option value="Books">Books</option>
                <option value="School Supplies">School Supplies</option>
                <option value="Clothing">Clothing</option>
                <option value="Bags">Bags</option>
                <option value="Household Items">Household Items</option>
                <option value="Electronics">Electronics</option>
                <option value="Other">Other</option>
              </select>
              {errors.category && <p className="error-message">{errors.category}</p>}
            </div>

            <div className="input-group">
              <label htmlFor="condition">Condition</label>
              <select 
                id="condition" 
                value={formData.condition}
                onChange={handleChange}
                className={errors.condition ? 'is-invalid' : ''}
              >
                <option value="" disabled>Select the item's condition</option>
                <option value="New">New</option>
                <option value="Like New">Like New</option>
                <option value="Good">Good</option>
                <option value="Fair">Fair</option>
              </select>
              {errors.condition && <p className="error-message">{errors.condition}</p>}
            </div>
          </div>

          <div className="form-section">
            <h2>Owner Contact & Meetup</h2>
            <p className="contact-privacy-note">
              Your name comes from your account. Contact details are visible to users who can view this listing; choose a public place to meet.
            </p>
            <div className="input-group">
              <label htmlFor="meeting_place">Meeting Place</label>
              <input
                type="text"
                id="meeting_place"
                placeholder="e.g., HCDC main lobby"
                value={formData.meeting_place}
                onChange={handleChange}
                className={errors.meeting_place ? 'is-invalid' : ''}
                maxLength={255}
                required
              />
              {errors.meeting_place && <p className="error-message">{errors.meeting_place}</p>}
            </div>
            <div className="input-group">
              <label htmlFor="contact_number">Contact Number</label>
              <input
                type="tel"
                id="contact_number"
                placeholder="e.g., +63 917 123 4567"
                value={formData.contact_number}
                onChange={handleChange}
                className={errors.contact_number ? 'is-invalid' : ''}
                maxLength={32}
                required
              />
              {errors.contact_number && <p className="error-message">{errors.contact_number}</p>}
            </div>
            <div className="input-group">
              <label htmlFor="facebook_url">Facebook Profile Link</label>
              <input
                type="url"
                id="facebook_url"
                placeholder="https://www.facebook.com/your-profile"
                value={formData.facebook_url}
                onChange={handleChange}
                className={errors.facebook_url ? 'is-invalid' : ''}
                maxLength={2048}
                required
              />
              {errors.facebook_url && <p className="error-message">{errors.facebook_url}</p>}
            </div>
          </div>

          <div className="form-section">
            <div className="input-group">
              <label>Who can see this item?</label>
              <div className="radio-group">
                <label>
                  <input type="radio" name="visibility" value="community" checked={formData.visibility === 'community'} onChange={handleChange} />
                  Community (Everyone)
                </label>
                <label>
                  <input type="radio" name="visibility" value="hcdc_students" checked={formData.visibility === 'hcdc_students'} onChange={handleChange} />
                  HCDC Students Only
                </label>
              </div>
            </div>

            <div className="input-group">
              <label htmlFor="image">Upload Image</label>
              <input type="file" id="image" accept="image/jpeg,image/png,image/gif,image/webp" onChange={handleFileChange} />
              {errors.photo && <p className="error-message">{errors.photo}</p>}
            </div>
          </div>

          <div className="form-actions">
            {submitError && <p className="error-message" role="alert">{submitError}</p>}
            <button type="submit" className="btn btn-primary" disabled={submitting}>
              {submitting ? 'Submitting...' : 'Submit Item'}
            </button>
          </div>
        </form>
      </div>
    </div>
  );
};

export default AddItemPage;