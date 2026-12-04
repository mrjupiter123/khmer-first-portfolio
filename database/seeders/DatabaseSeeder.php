<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\{Article,Price,Destination,Setting};
class DatabaseSeeder extends Seeder {
    public function run(): void {
        Destination::firstOrCreate(['chat_id'=>'mock-admin'],['name'=>'Mock · private admin','mode'=>'mock','scope'=>'admin','enabled'=>true]);
        Destination::firstOrCreate(['chat_id'=>'mock-public'],['name'=>'Mock · public recap (gated)','mode'=>'mock','scope'=>'public','enabled'=>true]);
        foreach (['public_signals','public_performance','referrals'] as $key) Setting::firstOrCreate(['key'=>$key],['enabled'=>false]);
        foreach ([
            ['analysis','មុនសម្រេចចិត្តលើមាស សូមរៀបចំផែនការ','Before gold, make a plan','នេះជាអត្ថបទគំរូ មិនមែនជាការវិភាគទីផ្សារផ្ទាល់ទេ។ កំណត់ហានិភ័យ និងពិនិត្យប្រភពព័ត៌មាន មុនធ្វើការសម្រេចចិត្ត។','Sample editorial content, not current market analysis. Define your risk, check the source and plan your exit before considering a trade.'],
            ['education','ចាប់ផ្ដើមយល់ពី XAU/USD','Understanding XAU/USD','XAU/USD បង្ហាញតម្លៃមាសធៀបនឹងដុល្លារអាមេរិក។ តម្លៃអាចប្រែប្រួល ហើយការប្រើ leverage អាចបង្កើនការខាតបង់។','XAU/USD quotes gold against the US dollar. Prices fluctuate, and leverage can magnify losses. Learn how position size, spreads and stop orders affect risk.'],
            ['news','របៀបអានព័ត៌មានទីផ្សារដោយប្រុងប្រយ័ត្ន','Reading market news with care','អត្ថបទគំរូ៖ តែងតែពិនិត្យពេលវេលា ប្រភព និងបែងចែកការពិតពីមតិយោបល់។','Sample news explainer: check the publication time, identify the primary source and separate facts from commentary. No current event is asserted here.'],
            ['education','Stop loss មិនធានាតម្លៃបិទទេ','A stop loss does not guarantee an exit price','នៅពេលទីផ្សារប្រែប្រួលខ្លាំង តម្លៃបិទអាចខុសពីតម្លៃដែលបានកំណត់។ នេះជាមាតិកាអប់រំគំរូ។','In fast markets or gaps, an order can execute away from its stop level. This sample educational article makes no recommendation or performance claim.'],
        ] as [$category,$km,$en,$bodyKm,$bodyEn]) Article::firstOrCreate(['title_en'=>$en],['category'=>$category,'title_km'=>$km,'body_km'=>$bodyKm,'body_en'=>$bodyEn,'published'=>true,'sample'=>true]);
        Price::firstOrCreate(['source'=>'Illustrative fixture (not a quote provider)'],['instrument'=>'XAU/USD','value'=>'2600.0000','unit'=>'USD / troy oz','source_url'=>'https://example.com/sample-price','observed_at'=>'2026-12-03 21:00:00','kind'=>'previous_close','sample'=>true,'published'=>true]);
    }
}
