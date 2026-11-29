USE amazon_clone;

UPDATE products
SET image = CASE name
    WHEN 'Wireless Headphones' THEN 'headphones.jpg'
    WHEN 'Mechanical Keyboard' THEN 'keyboard.jpg'
    WHEN 'Wireless Mouse' THEN 'mouse.jpg'
    WHEN 'Classic Backpack' THEN 'backpack.jpg'
    WHEN 'Casual Sneakers' THEN 'sneakers.jpg'
    WHEN 'Insulated Water Bottle' THEN 'bottle.jpg'
    WHEN 'Desk Lamp' THEN 'lamp.jpg'
    WHEN 'Programming Fundamentals' THEN 'programming_fundamentals.jpg'
    WHEN 'Yoga Mat' THEN 'yoga_mat.jpg'
    WHEN 'USB-C Hub' THEN 'usb_c_hub.jpg'
    ELSE image
END
WHERE name IN (
    'Wireless Headphones',
    'Mechanical Keyboard',
    'Wireless Mouse',
    'Classic Backpack',
    'Casual Sneakers',
    'Insulated Water Bottle',
    'Desk Lamp',
    'Programming Fundamentals',
    'Yoga Mat',
    'USB-C Hub'
);
