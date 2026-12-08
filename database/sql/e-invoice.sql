-- phpMyAdmin SQL Dump
-- version 5.1.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 22, 2021 at 07:27 PM
-- Server version: 10.4.21-MariaDB
-- PHP Version: 7.4.23

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `e-invoice`
--

-- --------------------------------------------------------

--
-- Table structure for table `bank_deatails`
--

CREATE TABLE `bank_deatails` (
  `bank_id` int(50) NOT NULL,
  `bank_name` varchar(500) NOT NULL,
  `account_name` varchar(500) NOT NULL,
  `account_number` varchar(500) NOT NULL,
  `iban` varchar(500) NOT NULL,
  `swift_code` varchar(500) NOT NULL,
  `status` varchar(500) NOT NULL,
  `org_id` varchar(50) NOT NULL,
  `created_by` varchar(500) NOT NULL,
  `creation_date` date NOT NULL DEFAULT current_timestamp(),
  `updated_by` varchar(500) NOT NULL,
  `updated_date` date NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `customer_site`
--

CREATE TABLE `customer_site` (
  `customer_site_id` int(50) NOT NULL,
  `customer_id` int(50) NOT NULL,
  `customer_side_number` varchar(500) NOT NULL,
  `customer_side_name` varchar(500) NOT NULL,
  `country` varchar(500) NOT NULL,
  `province` varchar(500) NOT NULL,
  `state` varchar(500) NOT NULL,
  `city` varchar(500) NOT NULL,
  `address1` varchar(500) NOT NULL,
  `address2` varchar(500) NOT NULL,
  `postal_code` varchar(500) NOT NULL,
  `phone_number` varchar(500) NOT NULL,
  `contact_person` varchar(500) NOT NULL,
  `email_address` varchar(500) NOT NULL,
  `status` varchar(500) NOT NULL,
  `org_id` varchar(500) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `customer_site`
--

INSERT INTO `customer_site` (`customer_site_id`, `customer_id`, `customer_side_number`, `customer_side_name`, `country`, `province`, `state`, `city`, `address1`, `address2`, `postal_code`, `phone_number`, `contact_person`, `email_address`, `status`, `org_id`) VALUES
(4, 1, 'd32', 'demo', 'india', 'pr', 'maharashtra', 'dhule', 'behind sahil hotel', 'behind', '424001', '9876543617', 'cp', 'khan@olivesofts.com', 'yes', '');

-- --------------------------------------------------------

--
-- Table structure for table `cust_master`
--

CREATE TABLE `cust_master` (
  `customer_id` int(11) NOT NULL,
  `customer_number` varchar(500) NOT NULL,
  `customer_name` varchar(500) NOT NULL,
  `status` varchar(500) NOT NULL,
  `class` varchar(500) NOT NULL,
  `sales_person` varchar(500) NOT NULL,
  `payment_term` varchar(500) NOT NULL,
  `tax_rate` varchar(500) NOT NULL,
  `tax_reg_number` varchar(500) NOT NULL,
  `cr_number` varchar(30) NOT NULL,
  `org_id` varchar(30) NOT NULL,
  `creation date` date NOT NULL,
  `created by` varchar(500) NOT NULL,
  `updated date` date NOT NULL,
  `updated by` varchar(500) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `cust_master`
--

INSERT INTO `cust_master` (`customer_id`, `customer_number`, `customer_name`, `status`, `class`, `sales_person`, `payment_term`, `tax_rate`, `tax_reg_number`, `cr_number`, `org_id`, `creation date`, `created by`, `updated date`, `updated by`) VALUES
(1, '32154005', 'asad s', '', 'A', 'azim s', 'offline', '452321003', '8735464003', 'cr564003', '21332005', '0000-00-00', '', '0000-00-00', ''),
(2, '32154005', 'asad s', '', 'A', 'azim s', 'offline', '452321003', '8735464003', 'cr564003', '21332005', '0000-00-00', '', '0000-00-00', ''),
(3, '32154005', 'asad s', '', 'A', 'azim s', 'offline', '452321003', '8735464003', 'cr564003', '21332005', '0000-00-00', '', '0000-00-00', ''),
(4, '32154005', 'asad s', '', 'A', 'azim s', 'offline', '452321003', '8735464003', 'cr564003', '21332005', '0000-00-00', '', '0000-00-00', ''),
(5, '32154005', 'asad s', '', 'A', 'azim s', 'offline', '452321003', '8735464003', 'cr564003', '21332005', '0000-00-00', '', '0000-00-00', ''),
(6, '32154005', 'asad s', '', 'A', 'azim s', 'offline', '452321003', '8735464003', 'cr564003', '21332005', '0000-00-00', '', '0000-00-00', ''),
(7, '32154005', 'asad s', '', 'A', 'azim s', 'offline', '452321003', '8735464003', 'cr564003', '21332005', '0000-00-00', '', '0000-00-00', ''),
(8, '32154003', 'asad A', '', 'A', 'azim shaikh', 'online', '452321', '8735464', 'cr564', '21332', '0000-00-00', '', '0000-00-00', ''),
(9, '32154', 'asad shaikh abc', 'Deactive', 'B', 'azim shaikh az', 'online', 'asad shaikh abc', 'asad shaikh abc', 'asad shaikh abc', '213325', '0000-00-00', '', '0000-00-00', '');

-- --------------------------------------------------------

--
-- Table structure for table `invoice_line`
--

CREATE TABLE `invoice_line` (
  `invoice_id` int(50) NOT NULL,
  `invoice_line_id` int(50) NOT NULL,
  `line_number` varchar(500) NOT NULL,
  `item_code` varchar(500) NOT NULL,
  `item_description` varchar(500) NOT NULL,
  `quantity` varchar(50) NOT NULL,
  `unit_price` varchar(50) NOT NULL,
  `extended_price` varchar(50) NOT NULL,
  `vat_rate` varchar(50) NOT NULL,
  `vat_amount` varchar(50) NOT NULL,
  `total` varchar(50) NOT NULL,
  `org_id` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `invoice_master`
--

CREATE TABLE `invoice_master` (
  `invoice_id` int(50) NOT NULL,
  `invoice_number` varchar(500) NOT NULL,
  `invoice_date` date NOT NULL,
  `due_date` date NOT NULL,
  `soc_no` varchar(500) NOT NULL,
  `customer_number` varchar(500) NOT NULL,
  `customer_name` varchar(500) NOT NULL,
  `payment_term` varchar(500) NOT NULL,
  `vat_number` varchar(500) NOT NULL,
  `tax_reg_number` varchar(500) NOT NULL,
  `org_id` varchar(500) NOT NULL,
  `bank_name` varchar(500) NOT NULL,
  `account_number` varchar(500) NOT NULL,
  `iban` varchar(500) NOT NULL,
  `swift_code` varchar(500) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `invoice_master`
--

INSERT INTO `invoice_master` (`invoice_id`, `invoice_number`, `invoice_date`, `due_date`, `soc_no`, `customer_number`, `customer_name`, `payment_term`, `vat_number`, `tax_reg_number`, `org_id`, `bank_name`, `account_number`, `iban`, `swift_code`) VALUES
(1, '21231', '0000-00-00', '0000-00-00', 's54321', '32154', 'asad', '', 'vat351321', '', '', 'BOB', '17800006565454', 'ibn4654', '3213213'),
(2, '212315', '2021-10-10', '2021-10-10', 's5432145', '32154004', 'asad', '', 'vat351321', '', '', 'BOB', '17800006565454', 'ibn4654', '3213213'),
(3, '212315', '2021-10-10', '2021-11-10', 's54321458', '321540046', 'asad a', '', 'vat351321', '', '', 'BOB', '17800006565454', 'ibn4654', '3213213');

-- --------------------------------------------------------

--
-- Table structure for table `item_transaction`
--

CREATE TABLE `item_transaction` (
  `transaction_id` int(11) NOT NULL,
  `transaction_type` varchar(500) NOT NULL,
  `transaction_source` varchar(500) NOT NULL,
  `item_code` varchar(500) NOT NULL,
  `item_id` varchar(50) NOT NULL,
  `item_quantity` varchar(50) NOT NULL,
  `unit_price` varchar(50) NOT NULL,
  `value` varchar(500) NOT NULL,
  `vat_rate` varchar(50) NOT NULL,
  `total_vat` varchar(50) NOT NULL,
  `total_value` varchar(50) NOT NULL,
  `uom` varchar(50) NOT NULL,
  `unit_weight` varchar(50) NOT NULL,
  `org_id` varchar(50) NOT NULL,
  `bank_id` varchar(50) NOT NULL,
  `creation_date` date NOT NULL DEFAULT current_timestamp(),
  `created_by` varchar(50) NOT NULL,
  `updated_date` int(11) NOT NULL DEFAULT current_timestamp(),
  `updated_by` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `payment_master`
--

CREATE TABLE `payment_master` (
  `payment_id` int(11) NOT NULL,
  `payment_number` varchar(500) NOT NULL,
  `payment_date` varchar(500) NOT NULL,
  `due_date` varchar(500) NOT NULL,
  `po_no` varchar(50) NOT NULL,
  `supplier_number` varchar(50) NOT NULL,
  `supplier_name` varchar(500) NOT NULL,
  `payment_term` varchar(50) NOT NULL,
  `vat_number` varchar(50) NOT NULL,
  `tax_reg_number` varchar(50) NOT NULL,
  `org_id` varchar(50) NOT NULL,
  `invoice_number` varchar(50) NOT NULL,
  `extended_price` varchar(50) NOT NULL,
  `vat_rate` varchar(50) NOT NULL,
  `vat_amount` varchar(50) NOT NULL,
  `total` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `product`
--

CREATE TABLE `product` (
  `item_id` int(50) NOT NULL,
  `item_code` varchar(50) NOT NULL,
  `item_desc` varchar(500) NOT NULL,
  `type` varchar(500) NOT NULL,
  `uom` varchar(50) NOT NULL,
  `weight` varchar(50) NOT NULL,
  `unit_Price` varchar(50) NOT NULL,
  `min_stock` varchar(50) NOT NULL,
  `max_stock` varchar(50) NOT NULL,
  `status` varchar(50) NOT NULL,
  `category` varchar(50) NOT NULL,
  `org_id` varchar(50) NOT NULL,
  `created_by` varchar(500) NOT NULL,
  `updated_by` varchar(500) NOT NULL,
  `creation_date` date NOT NULL DEFAULT current_timestamp(),
  `updated_date` date NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `purchase_order_header`
--

CREATE TABLE `purchase_order_header` (
  `po_header_id` int(50) NOT NULL,
  `po_number` varchar(50) NOT NULL,
  `supplier_id` varchar(50) NOT NULL,
  `supplier_number` varchar(50) NOT NULL,
  `supplier_name` varchar(500) NOT NULL,
  `order_type` varchar(50) NOT NULL,
  `order_date` varchar(50) NOT NULL,
  `supplier_site_name` varchar(50) NOT NULL,
  `supplier_site_id` varchar(50) NOT NULL,
  `payment_term` varchar(50) NOT NULL,
  `status` varchar(50) NOT NULL,
  `currency` varchar(50) NOT NULL,
  `total_amount` varchar(50) NOT NULL,
  `tax_rate` varchar(50) NOT NULL,
  `tax_amount` varchar(50) NOT NULL,
  `total` varchar(50) NOT NULL,
  `org_id` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `purchase_order_line`
--

CREATE TABLE `purchase_order_line` (
  `po_line_id` int(50) NOT NULL,
  `po_header_id` varchar(50) NOT NULL,
  `supplier_id` varchar(50) NOT NULL,
  `item_id` varchar(50) NOT NULL,
  `item_code` varchar(50) NOT NULL,
  `item_description` varchar(500) NOT NULL,
  `need_by_date` varchar(50) NOT NULL,
  `uom` varchar(50) NOT NULL,
  `quantity` varchar(50) NOT NULL,
  `unit_price` varchar(50) NOT NULL,
  `line_price` varchar(50) NOT NULL,
  `line_tax` varchar(50) NOT NULL,
  `line_total` varchar(50) NOT NULL,
  `status` varchar(50) NOT NULL,
  `org_id` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `receipt`
--

CREATE TABLE `receipt` (
  `receipt_id` int(50) NOT NULL,
  `receipt_number` varchar(50) NOT NULL,
  `receipt_date` varchar(50) NOT NULL,
  `customer_name` varchar(500) NOT NULL,
  `invoice_number` varchar(50) NOT NULL,
  `receipt_type` varchar(500) NOT NULL,
  `bank_name` varchar(500) NOT NULL,
  `payment_term` varchar(500) NOT NULL,
  `vat_number` varchar(50) NOT NULL,
  `tax_reg_number` varchar(500) NOT NULL,
  `amount` varchar(500) NOT NULL,
  `currency` varchar(500) NOT NULL,
  `amount_sar` varchar(500) NOT NULL,
  `vat_rate` varchar(50) NOT NULL,
  `total_vat` varchar(50) NOT NULL,
  `total_amount` varchar(50) NOT NULL,
  `comments` varchar(500) NOT NULL,
  `org_id` varchar(50) NOT NULL,
  `created_by` varchar(50) NOT NULL,
  `updated_by` varchar(50) NOT NULL,
  `created_date` date NOT NULL DEFAULT current_timestamp(),
  `updated_date` date NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `refund`
--

CREATE TABLE `refund` (
  `refund_id` int(11) NOT NULL,
  `refund_number` varchar(50) NOT NULL,
  `refund_date` varchar(50) NOT NULL,
  `customer_name` varchar(500) NOT NULL,
  `invoice_number` varchar(50) NOT NULL,
  `payment_type` varchar(50) NOT NULL,
  `bank_ name` varchar(500) NOT NULL,
  `account_name` varchar(500) NOT NULL,
  `account_number` varchar(50) NOT NULL,
  `iban` varchar(50) NOT NULL,
  `swift_code` varchar(50) NOT NULL,
  `amount` varchar(50) NOT NULL,
  `currency` varchar(50) NOT NULL,
  `comments` varchar(500) NOT NULL,
  `org_id` varchar(50) NOT NULL,
  `created_by` varchar(50) NOT NULL,
  `updated_by` varchar(50) NOT NULL,
  `creation_date` date NOT NULL DEFAULT current_timestamp(),
  `updated_date` date NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `sales_order_header`
--

CREATE TABLE `sales_order_header` (
  `soc_header_id` int(30) NOT NULL,
  `soc_number` int(50) NOT NULL,
  `customer_id` int(50) NOT NULL,
  `customer_number` varchar(500) NOT NULL,
  `customer_name` varchar(500) NOT NULL,
  `customer_po` varchar(500) NOT NULL,
  `order_type` varchar(500) NOT NULL,
  `order_date` date NOT NULL,
  `customer_site_name` varchar(500) NOT NULL,
  `customer_site_id` int(50) NOT NULL,
  `sale_person` varchar(500) NOT NULL,
  `status` varchar(500) NOT NULL,
  `currency` varchar(500) NOT NULL,
  `total_amount` varchar(500) NOT NULL,
  `tax_rate` varchar(500) NOT NULL,
  `tax_amount` varchar(500) NOT NULL,
  `total` varchar(500) NOT NULL,
  `org_id` varchar(500) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `sales_order_header`
--

INSERT INTO `sales_order_header` (`soc_header_id`, `soc_number`, `customer_id`, `customer_number`, `customer_name`, `customer_po`, `order_type`, `order_date`, `customer_site_name`, `customer_site_id`, `sale_person`, `status`, `currency`, `total_amount`, `tax_rate`, `tax_amount`, `total`, `org_id`) VALUES
(1, 5654, 0, '32154', 'asad shaikh ', 'cspo12345', 'demo', '2021-10-11', '', 0, 'asad khan', 'yes', 'demo', '500', '40', '', '600', '');

-- --------------------------------------------------------

--
-- Table structure for table `sales_order_line`
--

CREATE TABLE `sales_order_line` (
  `soc_header_id` int(50) NOT NULL,
  `soc_line_Id` int(50) NOT NULL,
  `customer_id` int(50) NOT NULL,
  `item_id` int(50) NOT NULL,
  `item_code` varchar(500) NOT NULL,
  `item_description` varchar(500) NOT NULL,
  `line_type` varchar(500) NOT NULL,
  `quantity` varchar(500) NOT NULL,
  `uom` varchar(500) NOT NULL,
  `unit_price` varchar(500) NOT NULL,
  `line_price` varchar(500) NOT NULL,
  `line_tax` varchar(500) NOT NULL,
  `line_total` varchar(500) NOT NULL,
  `request_date` varchar(500) NOT NULL,
  `schedule_ship_date` varchar(500) NOT NULL,
  `status` varchar(500) NOT NULL,
  `org_id` varchar(500) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `supplier_master`
--

CREATE TABLE `supplier_master` (
  `supplier_id` int(11) NOT NULL,
  `supplier_number` varchar(50) NOT NULL,
  `supplier_name` varchar(50) NOT NULL,
  `status` varchar(50) NOT NULL,
  `class` varchar(50) NOT NULL,
  `payment_term` varchar(500) NOT NULL,
  `tax_rate` varchar(50) NOT NULL,
  `tax_reg_number` varchar(50) NOT NULL,
  `cr_number` varchar(50) NOT NULL,
  `org_id` varchar(50) NOT NULL,
  `creation_date` date NOT NULL DEFAULT current_timestamp(),
  `created_by` varchar(500) NOT NULL,
  `updated_date` date NOT NULL DEFAULT current_timestamp(),
  `updated_by` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `supplier_site`
--

CREATE TABLE `supplier_site` (
  `supplier_site_id` int(11) NOT NULL,
  `suplier_id` int(50) NOT NULL,
  `supplier_site_number` varchar(50) NOT NULL,
  `supplier_site_name` varchar(500) NOT NULL,
  `country` varchar(50) NOT NULL,
  `province` varchar(50) NOT NULL,
  `state` varchar(50) NOT NULL,
  `city` varchar(50) NOT NULL,
  `address1` varchar(500) NOT NULL,
  `address2` varchar(500) NOT NULL,
  `postal_code` varchar(50) NOT NULL,
  `phone_number` varchar(50) NOT NULL,
  `contact_person` varchar(50) NOT NULL,
  `email_address` varchar(50) NOT NULL,
  `status` varchar(50) NOT NULL,
  `org_id` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bank_deatails`
--
ALTER TABLE `bank_deatails`
  ADD PRIMARY KEY (`bank_id`);

--
-- Indexes for table `customer_site`
--
ALTER TABLE `customer_site`
  ADD PRIMARY KEY (`customer_site_id`),
  ADD KEY `customer_id` (`customer_id`);

--
-- Indexes for table `cust_master`
--
ALTER TABLE `cust_master`
  ADD PRIMARY KEY (`customer_id`);

--
-- Indexes for table `invoice_line`
--
ALTER TABLE `invoice_line`
  ADD PRIMARY KEY (`invoice_line_id`);

--
-- Indexes for table `invoice_master`
--
ALTER TABLE `invoice_master`
  ADD PRIMARY KEY (`invoice_id`);

--
-- Indexes for table `item_transaction`
--
ALTER TABLE `item_transaction`
  ADD PRIMARY KEY (`transaction_id`);

--
-- Indexes for table `payment_master`
--
ALTER TABLE `payment_master`
  ADD PRIMARY KEY (`payment_id`);

--
-- Indexes for table `product`
--
ALTER TABLE `product`
  ADD PRIMARY KEY (`item_id`);

--
-- Indexes for table `purchase_order_header`
--
ALTER TABLE `purchase_order_header`
  ADD PRIMARY KEY (`po_header_id`);

--
-- Indexes for table `purchase_order_line`
--
ALTER TABLE `purchase_order_line`
  ADD PRIMARY KEY (`po_line_id`);

--
-- Indexes for table `receipt`
--
ALTER TABLE `receipt`
  ADD PRIMARY KEY (`receipt_id`);

--
-- Indexes for table `refund`
--
ALTER TABLE `refund`
  ADD PRIMARY KEY (`refund_id`);

--
-- Indexes for table `sales_order_header`
--
ALTER TABLE `sales_order_header`
  ADD PRIMARY KEY (`soc_header_id`);

--
-- Indexes for table `sales_order_line`
--
ALTER TABLE `sales_order_line`
  ADD PRIMARY KEY (`soc_line_Id`);

--
-- Indexes for table `supplier_master`
--
ALTER TABLE `supplier_master`
  ADD PRIMARY KEY (`supplier_id`);

--
-- Indexes for table `supplier_site`
--
ALTER TABLE `supplier_site`
  ADD PRIMARY KEY (`supplier_site_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bank_deatails`
--
ALTER TABLE `bank_deatails`
  MODIFY `bank_id` int(50) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer_site`
--
ALTER TABLE `customer_site`
  MODIFY `customer_site_id` int(50) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `cust_master`
--
ALTER TABLE `cust_master`
  MODIFY `customer_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `invoice_line`
--
ALTER TABLE `invoice_line`
  MODIFY `invoice_line_id` int(50) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `invoice_master`
--
ALTER TABLE `invoice_master`
  MODIFY `invoice_id` int(50) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `item_transaction`
--
ALTER TABLE `item_transaction`
  MODIFY `transaction_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payment_master`
--
ALTER TABLE `payment_master`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `product`
--
ALTER TABLE `product`
  MODIFY `item_id` int(50) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `purchase_order_header`
--
ALTER TABLE `purchase_order_header`
  MODIFY `po_header_id` int(50) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `purchase_order_line`
--
ALTER TABLE `purchase_order_line`
  MODIFY `po_line_id` int(50) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `receipt`
--
ALTER TABLE `receipt`
  MODIFY `receipt_id` int(50) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `refund`
--
ALTER TABLE `refund`
  MODIFY `refund_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sales_order_header`
--
ALTER TABLE `sales_order_header`
  MODIFY `soc_header_id` int(30) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `sales_order_line`
--
ALTER TABLE `sales_order_line`
  MODIFY `soc_line_Id` int(50) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `supplier_master`
--
ALTER TABLE `supplier_master`
  MODIFY `supplier_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `supplier_site`
--
ALTER TABLE `supplier_site`
  MODIFY `supplier_site_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `customer_site`
--
ALTER TABLE `customer_site`
  ADD CONSTRAINT `fk_customer_id` FOREIGN KEY (`customer_id`) REFERENCES `cust_master` (`customer_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
