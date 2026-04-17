<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;



class WebsiteController extends Controller
{
    public function landing(){
        return view('welcome');
    }
    public function sendContactForm(Request $request)
    {
        Log::info('Contact form received:', $request->all());

        // Validate the request
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'subject' => 'required|string|in:quotation,demo,booking,inquiry,partnership,support,feedback',
            'message' => 'required|string|min:10|max:5000'
        ]);

        try {
            // Debug: Log the email being used
            Log::info('Company email: ' . config('mail.from.address'));
            
            $companyEmail = config('mail.from.address', 'touchstarmedicalenterprisesinc@gmail.com');
            
            // Send email to company
            Mail::send([], [], function ($message) use ($validated, $companyEmail) {
                $message->to($companyEmail)
                        ->subject('📧 New Contact Form - ' . $this->getSubjectLabel($validated['subject']))
                        ->html($this->getContactCompanyEmailHTML($validated));
            });

            // Send confirmation email to customer
            Mail::send([], [], function ($message) use ($validated) {
                $message->to($validated['email'])
                        ->subject('✅ We Received Your Message - Touchstar Medical')
                        ->html($this->getContactCustomerEmailHTML($validated));
            });

            Log::info('Contact emails sent successfully');

            return response()->json([
                'success' => true,
                'message' => 'Your message has been sent successfully. We will get back to you shortly.'
            ]);

        } catch (\Exception $e) {
            Log::error('Contact form error: ' . $e->getMessage());
            Log::error('Error trace: ' . $e->getTraceAsString());

            return response()->json([
                'success' => false,
                'message' => 'An error occurred while sending your message. Please try again later.'
            ], 500);
        }
    }

    private function getSubjectLabel($subject)
    {
        $subjectMap = [
            'quotation' => 'Quotation Request',
            'demo' => 'Product Demonstration Request',
            'booking' => 'Test/Service Booking',
            'inquiry' => 'General Inquiry',
            'partnership' => 'Partnership Opportunity',
            'support' => 'Technical Support',
            'feedback' => 'Feedback & Suggestions'
        ];

        return $subjectMap[$subject] ?? 'Contact Form Submission';
    }

    private function getContactCompanyEmailHTML($data)
    {
        $subjectLabel = $this->getSubjectLabel($data['subject']);

        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Contact Form</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 20px; background-color: #f4f7fa;">
    <div style="max-width: 600px; margin: 0 auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
        <div style="background: linear-gradient(135deg, #1565C0 0%, #1976D2 100%); color: white; padding: 30px; text-align: center;">
            <h1 style="margin: 0; font-size: 24px;">📧 New Contact Form Submission</h1>
            <p style="margin: 10px 0 0 0; opacity: 0.95;">A customer has reached out to you</p>
        </div>
        
        <div style="padding: 30px;">
            <div style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin-bottom: 25px; border-radius: 4px;">
                <strong>⚡ Action Required:</strong> Please review and respond to this inquiry within 24 hours.
            </div>
            
            <div style="background: linear-gradient(135deg, #1565C0 0%, #1976D2 100%); color: white; padding: 20px; border-radius: 8px; text-align: center; margin: 25px 0;">
                <p style="margin: 0 0 5px 0; opacity: 0.9; font-size: 14px;">Subject Category</p>
                <h2 style="margin: 0;">{$subjectLabel}</h2>
            </div>
            
            <h3 style="color: #1565C0; margin-bottom: 20px;">Customer Information</h3>
            
            <div style="background: #f8f9fa; border-radius: 8px; padding: 20px; margin: 20px 0;">
                <table style="width: 100%;">
                    <tr><td style="padding: 10px 0; border-bottom: 1px solid #eee;"><strong>Name:</strong></td><td style="padding: 10px 0; border-bottom: 1px solid #eee;">{$data['name']}</td></tr>
                    <tr><td style="padding: 10px 0; border-bottom: 1px solid #eee;"><strong>Email:</strong></td><td style="padding: 10px 0; border-bottom: 1px solid #eee;"><a href="mailto:{$data['email']}" style="color: #1565C0;">{$data['email']}</a></td></tr>
                    <tr><td style="padding: 10px 0; border-bottom: 1px solid #eee;"><strong>Subject:</strong></td><td style="padding: 10px 0; border-bottom: 1px solid #eee;">{$data['subject']}</td></tr>
                    <tr><td style="padding: 10px 0;"><strong>Submission Time:</strong></td><td style="padding: 10px 0;">{$this->getCurrentDateTime()}</td></tr>
                </table>
            </div>
            
            <h3 style="color: #1565C0; margin-bottom: 20px;">Message</h3>
            
            <div style="background: #ffffff; padding: 20px; border-radius: 5px; border: 1px solid #e0e0e0; margin: 20px 0; white-space: pre-wrap; word-wrap: break-word;">
                {$data['message']}
            </div>
            
            <div style="text-align: center; margin-top: 30px;">
                <a href="mailto:{$data['email']}" style="display: inline-block; padding: 12px 30px; background: #1565C0; color: white; text-decoration: none; border-radius: 6px; font-weight: bold;">📧 Reply to Customer</a>
            </div>
        </div>
        
        <div style="background: #f8f9fa; padding: 20px; text-align: center; color: #6c757d; font-size: 14px;">
            <p style="margin: 0 0 10px 0;"><strong>Touchstar Medical Enterprises Inc.</strong></p>
            <p style="margin: 0;">This is an automated notification from your website contact form.</p>
        </div>
    </div>
</body>
</html>
HTML;
    }

    private function getContactCustomerEmailHTML($data)
    {
        $subjectLabel = $this->getSubjectLabel($data['subject']);

        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Message Received Confirmation</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 20px; background-color: #f4f7fa;">
    <div style="max-width: 600px; margin: 0 auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
        <div style="background: linear-gradient(135deg, #1565C0 0%, #1976D2 100%); color: white; padding: 40px 30px; text-align: center;">
            <div style="font-size: 50px; margin-bottom: 10px;">✅</div>
            <h1 style="margin: 0 0 10px 0; font-size: 28px;">Message Received</h1>
            <p style="margin: 0; opacity: 0.95;">Thank you for contacting us</p>
        </div>
        
        <div style="padding: 40px 30px;">
            <div style="font-size: 18px; color: #1565C0; font-weight: bold; margin-bottom: 20px;">Hello {$data['name']},</div>
            
            <p>Thank you for reaching out to Touchstar Medical Enterprises Inc. We have received your message and appreciate you taking the time to contact us.</p>
            
            <div style="background: #f8f9fa; border-left: 4px solid #1565C0; padding: 20px; margin: 25px 0; border-radius: 4px;">
                <h3 style="margin: 0 0 10px 0; color: #1565C0; font-size: 18px;">Your Message Details:</h3>
                <p style="margin: 5px 0;"><strong>Subject:</strong> {$subjectLabel}</p>
                <p style="margin: 5px 0;"><strong>Submission Time:</strong> {$this->getCurrentDateTime()}</p>
            </div>
            
            <div style="background: #e3f2fd; padding: 20px; border-radius: 8px; margin: 25px 0;">
                <h4 style="margin: 0 0 15px 0; color: #1565C0;">📋 What Happens Next?</h4>
                <ul style="margin: 0; padding-left: 20px;">
                    <li style="margin: 8px 0;">Our team will review your message</li>
                    <li style="margin: 8px 0;">We'll get back to you within <strong>24-48 business hours</strong></li>
                    <li style="margin: 8px 0;">If urgent, you can call us directly</li>
                </ul>
            </div>
            
            <p>In the meantime, if you have any urgent questions or would like to speak with someone immediately, please don't hesitate to contact us using the information below.</p>
            
            <div style="background: #f8f9fa; padding: 25px; border-radius: 8px; margin: 25px 0; text-align: center;">
                <h4 style="margin: 0 0 15px 0; color: #333;">📞 Contact Information</h4>
                <div style="margin: 10px 0; font-size: 15px;"><strong>Phone:</strong> <a href="tel:+63282925833" style="color: #1565C0; text-decoration: none; font-weight: bold;">(02) 8292 5833</a></div>
                <div style="margin: 10px 0; font-size: 15px;"><strong>Mobile:</strong> <a href="tel:+639178092569" style="color: #1565C0; text-decoration: none; font-weight: bold;">+63 917 809 2569</a></div>
                <div style="margin: 10px 0; font-size: 15px;"><strong>Email:</strong> <a href="mailto:touchstarmedicalenterprisesinc@gmail.com" style="color: #1565C0; text-decoration: none; font-weight: bold;">touchstarmedicalenterprisesinc@gmail.com</a></div>
                <div style="margin: 10px 0; font-size: 15px;"><strong>Address:</strong> 185 Concha Cruz Drive, Almanza Uno, Parañaque City, Metro Manila, Philippines</div>
            </div>
        </div>
        
        <div style="background: #f8f9fa; padding: 30px; text-align: center; color: #6c757d; font-size: 14px;">
            <p style="margin: 0 0 15px 0;"><strong>Touchstar Medical Enterprises Inc.</strong></p>
            <p style="margin: 0 0 20px 0;">Your trusted partner in laboratory solutions</p>
            <div style="margin: 20px 0;">
                <a href="https://www.facebook.com/TouchstarMedical" style="display: inline-block; margin: 0 10px; color: #1565C0; text-decoration: none;">📘 Facebook</a>
                <a href="mailto:touchstarmedicalenterprisesinc@gmail.com" style="display: inline-block; margin: 0 10px; color: #1565C0; text-decoration: none;">✉️ Email</a>
            </div>
            <p style="margin: 20px 0 0 0; font-size: 12px; color: #999;">
                This email confirms we received your message.<br>
                © {$this->getCurrentYear()} Touchstar Medical Enterprises Inc. All rights reserved.
            </p>
        </div>
    </div>
</body>
</html>
HTML;
    }
    
    private function getCurrentDateTime()
    {
        return now()->format('F d, Y - h:i A');
    }

    private function getCurrentYear()
    {
        return date('Y');
    }

    public function about(){
        return view('about');
    }
  public function services(){
    // Fetch all products from the database
    $products = Product::all();
    
    // Transform the products data for the view
    $equipmentData = $products->map(function($product) {
        // Handle main image
        $mainImage = !empty($product->images) ? asset('storage/' . $product->images[0]) : null;
        
        // Handle thumbnail images - convert all to full URLs
        $thumbnailImages = [];
        if (!empty($product->thumbnail_images)) {
            foreach ($product->thumbnail_images as $thumbnail) {
                if (!empty($thumbnail)) {
                    $thumbnailImages[] = asset('storage/' . $thumbnail);
                }
            }
        }
        
        // If no thumbnails but there's a main image, use it as thumbnail too
        if (empty($thumbnailImages) && $mainImage) {
            $thumbnailImages[] = $mainImage;
        }
        
        // SIMPLE: Reagent lists are already strings, just pass them as-is
        $reagentLists = $product->reagent_lists ?? [];
        
        // Handle brochure URL
        $brochureUrl = null;
        if ($product->brochure) {
            $brochureUrl = asset('storage/' . $product->brochure);
        }
        
        return [
            'id' => $product->id,
            'name' => $product->name,
            'category' => $product->category,
            'description' => $product->description,
            'overview' => $product->overview,
            'image' => $mainImage ?: asset('images/default-product.png'),
            'thumbnailImages' => $thumbnailImages,
            'throughput' => $product->specifications['throughput'] ?? 'N/A',
            'specs' => $product->specifications ? array_values($product->specifications) : [],
            'features' => $product->features ?? [],
            'applications' => $product->applications ?? [],
            'technical_specs' => $product->technical_specs ?? [],
            'certifications' => $product->certifications ?? [],
            'reagent_lists' => $reagentLists, // Already in correct format
            'category_color' => $product->getCategoryColor(),
            'category_icon' => $product->getCategoryIcon(),
            'brochure' => $brochureUrl,
            'sort_order' => $product->sort_order
        ];
    })->toArray();
    
    // Group by category for filter functionality
    $categories = [
        ['id' => 'hematology', 'name' => 'Hematology', 'icon' => 'fas fa-tint', 'color' => '#FF6B6B'],
        ['id' => 'chemistry', 'name' => 'Clinical Chemistry', 'icon' => 'fas fa-flask', 'color' => '#4ECDC4'],
        ['id' => 'immunology', 'name' => 'Immunology/Serology', 'icon' => 'fas fa-virus', 'color' => '#95E1D3'],
        ['id' => 'coagulation', 'name' => 'Coagulation', 'icon' => 'fas fa-droplet', 'color' => '#F38181'],
        ['id' => 'microscopy', 'name' => 'Clinical Microscopy', 'icon' => 'fas fa-microscope', 'color' => '#AA96DA'],
        ['id' => 'molecular', 'name' => 'Molecular Diagnostics', 'icon' => 'fas fa-dna', 'color' => '#FCBAD3'],
        ['id' => 'service', 'name' => 'Service', 'icon' => 'fas fa-cogs', 'color' => '#FFD166']
    ];
    
    return view('services', compact('products', 'equipmentData', 'categories'));
}


 public function requestQuote(Request $request)
    {
        \Log::info('Quote request received:', $request->all());
        
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:20',
            'company' => 'nullable|string|max:255',
            'machine_name' => 'required|string|max:255'
        ]);

        if ($validator->fails()) {
            \Log::error('Validation failed:', $validator->errors()->toArray());
            return response()->json([
                'success' => false,
                'message' => 'Please fill in all required fields',
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $request->all();

        try {
            // Send email to company
            $companyEmail = config('mail.from.address', 'touchstarmedicalenterprisesinc@gmail.com');
            
            Mail::send([], [], function ($message) use ($data, $companyEmail) {
                $message->to($companyEmail)
                        ->subject('📋 New Quote Request - ' . $data['machine_name'])
                        ->html($this->getQuoteCompanyEmailHTML($data));
            });

            // Send confirmation email to customer
            Mail::send([], [], function ($message) use ($data) {
                $message->to($data['email'])
                        ->subject('✅ Quote Request Confirmation - Touchstar Medical')
                        ->html($this->getQuoteCustomerEmailHTML($data));
            });

            \Log::info('Emails sent successfully');
            
            return response()->json([
                'success' => true,
                'message' => 'Quote request submitted successfully! We will contact you within 24 hours.'
            ]);

        } catch (\Exception $e) {
            \Log::error('Email sending failed: ' . $e->getMessage());
            \Log::error('Email error trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to send email. Please try again or contact us directly at (02) 8292 5833'
            ], 500);
        }
    }

    /**
     * Get Quote Request Company Email HTML
     */
    private function getQuoteCompanyEmailHTML($data)
    {
        $company = isset($data['company']) && !empty($data['company']) 
            ? '<tr><td style="padding: 10px 0; border-bottom: 1px solid #eee;"><strong>Company/Hospital:</strong></td><td style="padding: 10px 0; border-bottom: 1px solid #eee;">' . htmlspecialchars($data['company']) . '</td></tr>' 
            : '';

        return '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Quote Request</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 20px; background-color: #f4f7fa;">
    <div style="max-width: 600px; margin: 0 auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
        <div style="background: linear-gradient(135deg, #1565C0 0%, #1976D2 100%); color: white; padding: 30px; text-align: center;">
            <h1 style="margin: 0; font-size: 24px;">🎯 New Quote Request</h1>
            <p style="margin: 10px 0 0 0; opacity: 0.95;">A customer has requested a quote</p>
        </div>
        
        <div style="padding: 30px;">
            <div style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin-bottom: 25px; border-radius: 4px;">
                <strong>⚡ Action Required:</strong> Please review and respond to this quote request within 24 hours.
            </div>
            
            <div style="background: linear-gradient(135deg, #1565C0 0%, #1976D2 100%); color: white; padding: 20px; border-radius: 8px; text-align: center; margin: 25px 0;">
                <p style="margin: 0 0 5px 0; opacity: 0.9; font-size: 14px;">Equipment Requested</p>
                <h2 style="margin: 0;">' . htmlspecialchars($data['machine_name']) . '</h2>
            </div>
            
            <h3 style="color: #1565C0; margin-bottom: 20px;">Customer Information</h3>
            
            <div style="background: #f8f9fa; border-radius: 8px; padding: 20px; margin: 20px 0;">
                <table style="width: 100%;">
                    <tr><td style="padding: 10px 0; border-bottom: 1px solid #eee;"><strong>Name:</strong></td><td style="padding: 10px 0; border-bottom: 1px solid #eee;">' . htmlspecialchars($data['name']) . '</td></tr>
                    <tr><td style="padding: 10px 0; border-bottom: 1px solid #eee;"><strong>Email:</strong></td><td style="padding: 10px 0; border-bottom: 1px solid #eee;"><a href="mailto:' . htmlspecialchars($data['email']) . '" style="color: #1565C0;">' . htmlspecialchars($data['email']) . '</a></td></tr>
                    <tr><td style="padding: 10px 0; border-bottom: 1px solid #eee;"><strong>Phone:</strong></td><td style="padding: 10px 0; border-bottom: 1px solid #eee;"><a href="tel:' . htmlspecialchars($data['phone']) . '" style="color: #1565C0;">' . htmlspecialchars($data['phone']) . '</a></td></tr>
                    ' . $company . '
                    <tr><td style="padding: 10px 0; border-bottom: 1px solid #eee;"><strong>Request Date:</strong></td><td style="padding: 10px 0; border-bottom: 1px solid #eee;">' . now()->format('F d, Y - h:i A') . '</td></tr>
                </table>
            </div>
            
            <div style="text-align: center; margin-top: 30px;">
                <a href="mailto:' . htmlspecialchars($data['email']) . '" style="display: inline-block; padding: 12px 30px; background: #1565C0; color: white; text-decoration: none; border-radius: 6px; font-weight: bold;">📧 Reply to Customer</a>
            </div>
        </div>
        
        <div style="background: #f8f9fa; padding: 20px; text-align: center; color: #6c757d; font-size: 14px;">
            <p style="margin: 0 0 10px 0;"><strong>Touchstar Medical Enterprises Inc.</strong></p>
            <p style="margin: 0;">This is an automated notification from your website contact form.</p>
        </div>
    </div>
</body>
</html>';
    }

    /**
     * Get Quote Customer Email HTML
     */
    private function getQuoteCustomerEmailHTML($data)
    {
        return '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quote Request Confirmation</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 20px; background-color: #f4f7fa;">
    <div style="max-width: 600px; margin: 0 auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
        <div style="background: linear-gradient(135deg, #1565C0 0%, #1976D2 100%); color: white; padding: 40px 30px; text-align: center;">
            <div style="font-size: 50px; margin-bottom: 10px;">✅</div>
            <h1 style="margin: 0 0 10px 0; font-size: 28px;">Quote Request Received</h1>
            <p style="margin: 0; opacity: 0.95;">Thank you for your interest in our products</p>
        </div>
        
        <div style="padding: 40px 30px;">
            <div style="font-size: 18px; color: #1565C0; font-weight: bold; margin-bottom: 20px;">Hello ' . htmlspecialchars($data['name']) . ',</div>
            
            <p>Thank you for submitting a quote request through our website. We have received your inquiry and our sales team will review it shortly.</p>
            
            <div style="background: #f8f9fa; border-left: 4px solid #1565C0; padding: 20px; margin: 25px 0; border-radius: 4px;">
                <h3 style="margin: 0 0 10px 0; color: #1565C0; font-size: 18px;">Equipment Requested:</h3>
                <p style="margin: 0; font-size: 16px;">' . htmlspecialchars($data['machine_name']) . '</p>
            </div>
            
            <div style="background: #e3f2fd; padding: 20px; border-radius: 8px; margin: 25px 0;">
                <h4 style="margin: 0 0 15px 0; color: #1565C0;">📋 What Happens Next?</h4>
                <ul style="margin: 0; padding-left: 20px;">
                    <li style="margin: 8px 0;">Our sales team will review your request</li>
                    <li style="margin: 8px 0;">You\'ll receive a detailed quote within <strong>24 hours</strong></li>
                    <li style="margin: 8px 0;">We\'ll contact you at <strong>' . htmlspecialchars($data['email']) . '</strong> or <strong>' . htmlspecialchars($data['phone']) . '</strong></li>
                    <li style="margin: 8px 0;">We\'re available to answer any questions you may have</li>
                </ul>
            </div>
            
            <p>In the meantime, if you have any urgent questions or would like to speak with someone immediately, please don\'t hesitate to contact us using the information below.</p>
            
            <div style="background: #f8f9fa; padding: 25px; border-radius: 8px; margin: 25px 0; text-align: center;">
                <h4 style="margin: 0 0 15px 0; color: #333;">📞 Contact Information</h4>
                <div style="margin: 10px 0; font-size: 15px;"><strong>Phone:</strong> <a href="tel:+63282925833" style="color: #1565C0; text-decoration: none; font-weight: bold;">(02) 8292 5833</a></div>
                <div style="margin: 10px 0; font-size: 15px;"><strong>Mobile:</strong> <a href="tel:+639178092569" style="color: #1565C0; text-decoration: none; font-weight: bold;">+63 917 809 2569</a></div>
                <div style="margin: 10px 0; font-size: 15px;"><strong>Email:</strong> <a href="mailto:touchstarmedicalenterprisesinc@gmail.com" style="color: #1565C0; text-decoration: none; font-weight: bold;">touchstarmedicalenterprisesinc@gmail.com</a></div>
                <div style="margin: 10px 0; font-size: 15px;"><strong>Address:</strong>185 Concha Cruz Drive, Almanza Uno 1700 Parañaque City Metro Manila, Philippines 1000</div>
            </div>
        </div>
        
        <div style="background: #f8f9fa; padding: 30px; text-align: center; color: #6c757d; font-size: 14px;">
            <p style="margin: 0 0 15px 0;"><strong>Touchstar Medical Enterprises Inc.</strong></p>
            <p style="margin: 0 0 20px 0;">Your trusted partner in laboratory solutions</p>
            <div style="margin: 20px 0;">
                <a href="https://www.facebook.com/TouchstarMedical" style="display: inline-block; margin: 0 10px; color: #1565C0; text-decoration: none;">📘 Facebook</a>
                <a href="mailto:touchstarmedicalenterprisesinc@gmail.com" style="display: inline-block; margin: 0 10px; color: #1565C0; text-decoration: none;">✉️ Email</a>
            </div>
            <p style="margin: 20px 0 0 0; font-size: 12px; color: #999;">
                This email was sent because you requested a quote through our website.<br>
                © ' . date('Y') . ' Touchstar Medical Enterprises Inc. All rights reserved.
            </p>
        </div>
    </div>
</body>
</html>';
    }

    /**
     * Handle demo schedule submission
     */
    public function scheduleDemo(Request $request)
    {
        \Log::info('Demo schedule request received:', $request->all());
        
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:20',
            'company' => 'nullable|string|max:255',
            'date' => 'required|date|after:today',
            'time' => 'required',
            'demo_type' => 'required|in:virtual,onsite',
            'machine_name' => 'required|string|max:255'
        ]);

        if ($validator->fails()) {
            \Log::error('Validation failed:', $validator->errors()->toArray());
            return response()->json([
                'success' => false,
                'message' => 'Please fill in all required fields',
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $request->all();

        try {
            // Send email to company
            $companyEmail = config('mail.from.address', 'touchstarmedicalenterprisesinc@gmail.com');
            
            Mail::send([], [], function ($message) use ($data, $companyEmail) {
                $message->to($companyEmail)
                        ->subject('📅 New Demo Request - ' . $data['machine_name'])
                        ->html($this->getDemoCompanyEmailHTML($data));
            });

            // Send confirmation email to customer
            Mail::send([], [], function ($message) use ($data) {
                $message->to($data['email'])
                        ->subject('✅ Demo Scheduled - Touchstar Medical')
                        ->html($this->getDemoCustomerEmailHTML($data));
            });

            \Log::info('Demo emails sent successfully');
            
            return response()->json([
                'success' => true,
                'message' => 'Demo scheduled successfully! You will receive a confirmation email shortly.'
            ]);

        } catch (\Exception $e) {
            \Log::error('Demo email sending failed: ' . $e->getMessage());
            \Log::error('Email error trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to schedule demo. Please try again or contact us directly at (02) 8292 5833'
            ], 500);
        }
    }

    /**
     * Get Demo Company Email HTML
     */
    private function getDemoCompanyEmailHTML($data)
    {
        $company = isset($data['company']) && !empty($data['company']) 
            ? '<tr><td style="padding: 10px 0; border-bottom: 1px solid #eee;"><strong>Company/Hospital:</strong></td><td style="padding: 10px 0; border-bottom: 1px solid #eee;">' . htmlspecialchars($data['company']) . '</td></tr>' 
            : '';

        $demoType = $data['demo_type'] == 'virtual' ? 'Virtual Demo (Online)' : 'On-site Demo';

        return '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Demo Request</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 20px; background-color: #f4f7fa;">
    <div style="max-width: 600px; margin: 0 auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
        <div style="background: linear-gradient(135deg, #1565C0 0%, #1976D2 100%); color: white; padding: 30px; text-align: center;">
            <h1 style="margin: 0; font-size: 24px;">📅 New Demo Request</h1>
            <p style="margin: 10px 0 0 0; opacity: 0.95;">A customer wants to schedule a demo</p>
        </div>
        
        <div style="padding: 30px;">
            <div style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin-bottom: 25px; border-radius: 4px;">
                <strong>⚡ Action Required:</strong> Please confirm this demo appointment and contact the customer.
            </div>
            
            <div style="background: linear-gradient(135deg, #1565C0 0%, #1976D2 100%); color: white; padding: 20px; border-radius: 8px; text-align: center; margin: 25px 0;">
                <p style="margin: 0 0 5px 0; opacity: 0.9; font-size: 14px;">Equipment for Demo:</p>
                <h2 style="margin: 0;">' . htmlspecialchars($data['machine_name']) . '</h2>
            </div>
            
            <h3 style="color: #1565C0; margin-bottom: 20px;">Demo Details</h3>
            
            <div style="background: #f8f9fa; border-radius: 8px; padding: 20px; margin: 20px 0;">
                <table style="width: 100%;">
                    <tr><td style="padding: 10px 0; border-bottom: 1px solid #eee;"><strong>Date & Time:</strong></td><td style="padding: 10px 0; border-bottom: 1px solid #eee;">' . date('F d, Y', strtotime($data['date'])) . ' at ' . $data['time'] . '</td></tr>
                    <tr><td style="padding: 10px 0; border-bottom: 1px solid #eee;"><strong>Demo Type:</strong></td><td style="padding: 10px 0; border-bottom: 1px solid #eee;">' . $demoType . '</td></tr>
                </table>
            </div>
            
            <h3 style="color: #1565C0; margin-bottom: 20px;">Customer Information</h3>
            
            <div style="background: #f8f9fa; border-radius: 8px; padding: 20px; margin: 20px 0;">
                <table style="width: 100%;">
                    <tr><td style="padding: 10px 0; border-bottom: 1px solid #eee;"><strong>Name:</strong></td><td style="padding: 10px 0; border-bottom: 1px solid #eee;">' . htmlspecialchars($data['name']) . '</td></tr>
                    <tr><td style="padding: 10px 0; border-bottom: 1px solid #eee;"><strong>Email:</strong></td><td style="padding: 10px 0; border-bottom: 1px solid #eee;"><a href="mailto:' . htmlspecialchars($data['email']) . '" style="color: #1565C0;">' . htmlspecialchars($data['email']) . '</a></td></tr>
                    <tr><td style="padding: 10px 0; border-bottom: 1px solid #eee;"><strong>Phone:</strong></td><td style="padding: 10px 0; border-bottom: 1px solid #eee;"><a href="tel:' . htmlspecialchars($data['phone']) . '" style="color: #1565C0;">' . htmlspecialchars($data['phone']) . '</a></td></tr>
                    ' . $company . '
                    <tr><td style="padding: 10px 0; border-bottom: 1px solid #eee;"><strong>Request Date:</strong></td><td style="padding: 10px 0; border-bottom: 1px solid #eee;">' . now()->format('F d, Y - h:i A') . '</td></tr>
                </table>
            </div>
            
            <div style="text-align: center; margin-top: 30px;">
                <a href="mailto:' . htmlspecialchars($data['email']) . '" style="display: inline-block; padding: 12px 30px; background: #1565C0; color: white; text-decoration: none; border-radius: 6px; font-weight: bold; margin: 5px;">📧 Email Customer</a>
                <a href="tel:' . htmlspecialchars($data['phone']) . '" style="display: inline-block; padding: 12px 30px; background: #28a745; color: white; text-decoration: none; border-radius: 6px; font-weight: bold; margin: 5px;">📞 Call Customer</a>
            </div>
        </div>
        
        <div style="background: #f8f9fa; padding: 20px; text-align: center; color: #6c757d; font-size: 14px;">
            <p style="margin: 0 0 10px 0;"><strong>Touchstar Medical Enterprises Inc.</strong></p>
            <p style="margin: 0;">This is an automated notification from your website contact form.</p>
        </div>
    </div>
</body>
</html>';
    }

    /**
     * Get Demo Customer Email HTML
     */
    private function getDemoCustomerEmailHTML($data)
    {
        $demoType = $data['demo_type'] == 'virtual' ? 'Virtual Demo (Online)' : 'On-site Demo';
        $date = date('F d, Y', strtotime($data['date']));
        $company = isset($data['company']) && !empty($data['company']) ? htmlspecialchars($data['company']) : 'Not specified';

        return '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Demo Scheduled Confirmation</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 20px; background-color: #f4f7fa;">
    <div style="max-width: 600px; margin: 0 auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
        <div style="background: linear-gradient(135deg, #1565C0 0%, #1976D2 100%); color: white; padding: 40px 30px; text-align: center;">
            <div style="font-size: 50px; margin-bottom: 10px;">✅</div>
            <h1 style="margin: 0 0 10px 0; font-size: 28px;">Demo Scheduled Successfully</h1>
            <p style="margin: 0; opacity: 0.95;">Thank you for scheduling a demonstration</p>
        </div>
        
        <div style="padding: 40px 30px;">
            <div style="font-size: 18px; color: #1565C0; font-weight: bold; margin-bottom: 20px;">Hello ' . htmlspecialchars($data['name']) . ',</div>
            
            <p>Thank you for scheduling a demonstration with Touchstar Medical Enterprises Inc. Your demo has been confirmed.</p>
            
            <div style="background: #f8f9fa; border-radius: 8px; padding: 20px; margin: 25px 0; border: 2px solid #1565C0;">
                <h3 style="margin: 0 0 15px 0; color: #1565C0; text-align: center;">📅 Demo Appointment Details</h3>
                <table style="width: 100%;">
                    <tr><td style="padding: 10px 0; border-bottom: 1px solid #eee;"><strong>Equipment:</strong></td><td style="padding: 10px 0; border-bottom: 1px solid #eee;">' . htmlspecialchars($data['machine_name']) . '</td></tr>
                    <tr><td style="padding: 10px 0; border-bottom: 1px solid #eee;"><strong>Date:</strong></td><td style="padding: 10px 0; border-bottom: 1px solid #eee;">' . $date . '</td></tr>
                    <tr><td style="padding: 10px 0; border-bottom: 1px solid #eee;"><strong>Time:</strong></td><td style="padding: 10px 0; border-bottom: 1px solid #eee;">' . $data['time'] . '</td></tr>
                    <tr><td style="padding: 10px 0;"><strong>Type:</strong></td><td style="padding: 10px 0;">' . $demoType . '</td></tr>
                </table>
            </div>
            
            <div style="background: #e3f2fd; padding: 20px; border-radius: 8px; margin: 25px 0;">
                <h4 style="margin: 0 0 15px 0; color: #1565C0;">📋 What Happens Next?</h4>
                <ul style="margin: 0; padding-left: 20px;">
                    <li style="margin: 8px 0;">Our technical team will contact you within 24 hours to confirm details</li>
                    ' . ($data['demo_type'] == 'virtual' ? 
                    '<li style="margin: 8px 0;">For virtual demos: We will send you a Zoom/Teams link 1 hour before the scheduled time</li>' : 
                    '<li style="margin: 8px 0;">For on-site demos: Our representative will arrive 15 minutes before the scheduled time</li>') . '
                    <li style="margin: 8px 0;">Please ensure all required personnel are available</li>
                    <li style="margin: 8px 0;">Have your questions and requirements ready</li>
                </ul>
            </div>
            
            <div style="background: #f8f9fa; padding: 25px; border-radius: 8px; margin: 25px 0; text-align: center;">
                <h4 style="margin: 0 0 15px 0; color: #333;">📞 Need to Reschedule or Cancel?</h4>
                <p style="margin: 0 0 15px 0;">Please contact us at least 24 hours before the scheduled demo:</p>
                <div style="margin: 10px 0; font-size: 15px;"><strong>Phone:</strong> <a href="tel:+63282925833" style="color: #1565C0; text-decoration: none; font-weight: bold;">(02) 8292 5833</a></div>
                <div style="margin: 10px 0; font-size: 15px;"><strong>Email:</strong> <a href="mailto:touchstarmedicalenterprisesinc@gmail.com" style="color: #1565C0; text-decoration: none; font-weight: bold;">touchstarmedicalenterprisesinc@gmail.com</a></div>
            </div>
        </div>
        
        <div style="background: #f8f9fa; padding: 30px; text-align: center; color: #6c757d; font-size: 14px;">
            <p style="margin: 0 0 15px 0;"><strong>Touchstar Medical Enterprises Inc.</strong></p>
            <p style="margin: 0 0 20px 0;">Your trusted partner in laboratory solutions</p>
            <div style="margin: 20px 0;">
                <a href="https://www.facebook.com/TouchstarMedical" style="display: inline-block; margin: 0 10px; color: #1565C0; text-decoration: none;">📘 Facebook</a>
                <a href="mailto:touchstarmedicalenterprisesinc@gmail.com" style="display: inline-block; margin: 0 10px; color: #1565C0; text-decoration: none;">✉️ Email</a>
            </div>
            <p style="margin: 20px 0 0 0; font-size: 12px; color: #999;">
                This email confirms your demo appointment.<br>
                © ' . date('Y') . ' Touchstar Medical Enterprises Inc. All rights reserved.
            </p>
        </div>
    </div>
</body>
</html>';
    }

}
