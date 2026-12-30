# Swapna Art Hub – Artist Administration Guide

Welcome! This guide will help you manage your art website. You do not need any technical knowledge to follow these instructions. Everything is explained step by step.

If you ever get stuck, don't worry — just close the page without saving and nothing will be changed.

---

## 1. Logging In

### Your admin page address

Type this in your browser:

```
https://www.swapnaarthub.com/wp-admin
```

### Signing in

1. Enter your **username** and **password**
2. Click **Log In**
3. You will see your dashboard — this is where you manage everything

### What if you are locked out?

If you forget your password:

1. Go to `https://www.swapnaarthub.com/wp-admin`
2. Click **Lost your password?**
3. Enter your email address
4. Check your inbox for a password reset email
5. Click the link in the email and choose a new password

If you are not receiving the email, contact your website administrator.

---

## 2. Adding New Artwork

This is the most important thing you will do on your site. Follow these steps carefully.

### Step 1: Go to the artwork section

After logging in, look at the left side menu. Click on **Artwork**, then click **Add Artwork**.

### Step 2: Add a title

At the top of the page, you will see a box that says "Add title". Type the name of your artwork here.

**Example:** `Blue Lotus Mandala – Original`

### Step 3: Add a description

Below the title, there is a large text area. Write a description of the artwork here.

**Example:**
> This mandala was created using fine-tipped pens on 300gsm watercolour paper. The lotus design represents purity and spiritual growth. Hand-drawn with love in Amsterdam.

You can make text **bold**, add bullet points, or write in paragraphs — just like in a word processor.

### Step 4: Upload photos

On the right side of the page, look for a section called **Product Image** or **Artwork Image**.

1. Click **Set product image**
2. Click **Upload Files**
3. Click **Select Files** and choose a photo from your computer
4. Click **Set product image** (blue button at the bottom right)

**For additional photos** (showing different angles):
1. Look for the **Product Gallery** section below the main image
2. Click **Add product gallery images**
3. Upload more photos the same way

**Photo tips:**
- Supported formats: JPG, PNG, WebP
- Recommended size: at least 1200 x 1200 pixels
- Good lighting makes a huge difference — natural daylight works best
- Take photos straight-on, not at an angle

### Step 5: Add a video (optional)

If you have a video of you creating the artwork (from YouTube or Vimeo):

1. Look for a field called **Video URL** or **Artwork Video**
2. Paste the YouTube or Vimeo link

**Example:** `https://www.youtube.com/watch?v=abc123`

### Step 6: Set the price

On the right side, find the **Product Data** section. Click **General**.

1. In the **Regular price (€)** field, type the price in euros
2. Use a dot for decimal places: `245.00` means €245

If you want to offer a sale price, fill in **Sale price** as well.

### Step 7: Set the quantity

For original artwork (one-of-a-kind pieces):

1. Click the **Inventory** tab in the Product Data section
2. Tick the box next to **Manage stock**
3. Set **Stock quantity** to `1`
4. Set **Allow backorders** to `Do not allow`

This ensures only one person can buy it, and the artwork automatically shows as "Sold Out" once purchased.

### Step 8: Choose a category

On the right side, find **Product Categories**.

Tick the box next to the appropriate category, for example:
- Mandalas
- Original Artwork
- Prints (if applicable)

If you need a new category, click **Add new category**, type the name, and click **Add**.

### Step 9: Publish or save as draft

At the top right of the page, you have two options:

- **Save Draft** – The artwork is saved but not visible to visitors yet. Use this if you are not ready to show it.
- **Publish** – The artwork goes live immediately and visitors can see and buy it.

### Step 10: Preview before publishing

Before publishing, click **Preview** (next to the Publish button) to see how the artwork will look to visitors.

If everything looks good, go back and click **Publish**.

---

## 3. Managing Existing Artwork

### Finding your artwork

1. Click **Artwork** in the left menu
2. You will see a list of all your artworks
3. Use the search box at the top to search by name
4. Click on any artwork title to open and edit it

### Editing details and prices

1. Open the artwork you want to change
2. Make your edits (title, description, price, etc.)
3. Click **Update** (the blue button at the top right) to save your changes

### Changing photos

1. Open the artwork
2. Click the existing photo in the **Product Image** section
3. To replace it: click the photo, then click **Remove product image**, then upload a new one
4. Click **Update** to save

### Adjusting quantity

If you have made a print and have multiple copies:

1. Open the artwork
2. Go to **Product Data → Inventory**
3. Change the number in **Stock quantity**
4. Click **Update**

---

## 4. Marking Artwork as Sold

This is an important task to do when you sell an original piece offline (at a market, event, or in person) — not through the website.

### Why do this?

If a piece is sold in person but still shows as available on your website, someone else might try to buy it online. Marking it as sold prevents this.

### Step-by-step: Mark as sold

1. Click **Artwork** in the left menu
2. Find the artwork that was sold
3. Click the artwork title to open it
4. In the **Product Data → Inventory** section:
   - Set **Stock quantity** to `0`
   - Or set **Stock status** to **Out of stock**
5. Click **Update**

The artwork will now show a "Sold Out" badge on your website.

### What happens automatically for online sales?

When someone buys through your website, the stock automatically drops to 0 and the artwork shows as sold. **You do not need to do anything.**

### Restoring artwork if it becomes available again

For example, if a sale falls through or you decide to sell a print:

1. Open the artwork
2. Set **Stock quantity** back to `1` (or however many you have)
3. Set **Stock status** to **In stock**
4. Click **Update**

---

## 5. Managing Orders

### Finding orders

1. Click **WooCommerce** in the left menu
2. Click **Orders**
3. You will see a list of all orders, with the most recent at the top

### Understanding the order list

Each order shows:
- Order number
- Customer name
- Date
- Status (Processing, Completed, Refunded, etc.)
- Total amount

### Processing an order

When someone places an order, you will receive an email. To process it:

1. Open the order by clicking its number
2. Review the artwork ordered and the shipping address
3. Pack and ship the artwork
4. Once shipped, change the status to **Completed**:
   - Find the **Order Status** dropdown at the top right
   - Change it to **Completed**
   - Click **Update**

The customer will automatically receive a shipping confirmation email.

### Issuing a refund

> ⚠️ Refunds cannot be undone. Be sure before proceeding.

1. Open the order
2. Scroll down to the **Order Totals** section
3. Click **Refund**
4. Enter the amount to refund
5. Add a reason (optional, but helpful for your records)
6. Click **Refund via Stripe** (money goes back to the customer's card automatically)

### Downloading order details

To download a summary of orders:

1. Go to **WooCommerce → Reports**
2. Choose the date range
3. Click **Export CSV** to download a spreadsheet

---

## 6. Gallery Management

### How the gallery works

The Gallery page shows all your published artwork in a grid. It automatically updates whenever you add or remove artwork. You do not need to manage it manually.

### Featured artwork

To highlight specific artwork on the homepage:

1. Open the artwork you want to feature
2. Look for a checkbox or toggle labelled **Featured** (usually in the right sidebar under **Catalog visibility**)
3. Tick the box and click **Update**

Featured artwork may appear in a special section on your homepage.

### Ordering artwork

Artwork is ordered by publication date, with newest first. To change the order, you can edit the publication date:

1. Open the artwork
2. In the **Publish** box at the top right, click the date shown
3. Change the date to control where it appears in the list
4. Click **Update**

---

## 7. Shop Management

### Shop vs Gallery

- The **Shop** page is for buying — it shows prices, an Add to Cart button, and stock status
- The **Gallery** page is for browsing — it shows your artwork in a beautiful layout, with links to individual pieces

### Managing shipping costs

1. Go to **WooCommerce → Settings → Shipping**
2. Click on your shipping zone (e.g., "Netherlands" or "Europe")
3. Click **Edit** next to the shipping method
4. Update the flat rate cost
5. Click **Save changes**

### Managing coupons

If you want to offer a discount code:

1. Go to **WooCommerce → Coupons**
2. Click **Add coupon**
3. Set a coupon code (e.g., `AUTUMN20`)
4. Choose the discount type (Percentage discount or Fixed cart discount)
5. Enter the amount (e.g., `20` for 20% off)
6. Set an expiry date if desired
7. Click **Publish**

Share the code with customers in email newsletters or social media.

---

## 8. Account Settings

### Changing your password

1. Click on your name or avatar at the top right of any admin page
2. Click **Edit Profile** (or go to **Users → Your Profile**)
3. Scroll down to the **Account Management** section
4. Click **Generate Password** or type a new password in the field provided
5. Click **Update Profile**

**Choose a strong password** — at least 12 characters with a mix of letters, numbers, and symbols.

### Setting up two-factor authentication (recommended)

Two-factor authentication (2FA) makes it much harder for anyone to break into your account, even if they know your password.

**How to set it up:**

1. Install the **Google Authenticator** or **Authy** app on your phone
2. In WordPress, go to **Users → Your Profile**
3. Look for a **Two-Factor Authentication** section
4. Follow the instructions to scan the QR code with your app
5. Enter the 6-digit code shown in the app to verify
6. Save your profile

After this, every time you log in, you will need both your password and the 6-digit code from your phone.

> We strongly recommend setting this up — it protects your business and your customers' data.

---

## Need Help?

If you get stuck or something looks wrong, contact your website administrator. Do not make changes you are unsure about — it is always safe to click **Cancel** or close the browser tab without saving.
